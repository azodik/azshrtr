<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use App\Models\ApiRequestLog;
use App\Models\Organization;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class LogApiRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        $requestId = $this->requestId($request);
        $request->attributes->set('azshrtr.request_id', $requestId);
        $startedAt = hrtime(true);

        try {
            $response = $next($request);
        } catch (Throwable $exception) {
            try {
                $this->record($request, null, $requestId, $startedAt, $exception);
            } catch (Throwable) {
                // Request tracing must never break an API response.
            }

            throw $exception;
        }

        $response->headers->set('X-Request-Id', $requestId);

        try {
            $this->record($request, $response, $requestId, $startedAt);
        } catch (Throwable) {
            // Request tracing must never break an API response.
        }

        return $response;
    }

    private function requestId(Request $request): string
    {
        $incoming = trim((string) $request->header('X-Request-Id', ''));

        if ($incoming !== '' && preg_match('/^[A-Za-z0-9._-]{8,64}$/', $incoming) === 1) {
            return $incoming;
        }

        return (string) Str::uuid();
    }

    private function record(
        Request $request,
        ?Response $response,
        string $requestId,
        int $startedAt,
        ?Throwable $exception = null,
    ): void {
        $route = $request->route();
        $apiKey = $request->attributes->get('api_key');
        if (! $apiKey instanceof ApiKey) {
            $apiKey = null;
        }

        $organization = $apiKey?->organization;
        if (! $organization instanceof Organization) {
            $organization = $this->organization($request, $route?->parameter('organizationId'));
        }

        $statusCode = $response?->getStatusCode() ?? $this->exceptionStatus($exception);

        $bytes = 0;
        if ($response !== null && ! $response instanceof StreamedResponse) {
            $content = $response->getContent();
            $bytes = is_string($content) ? strlen($content) : 0;
        }

        $metadata = null;
        if ($apiKey !== null) {
            $metadata = [
                'api_key_id' => $apiKey->id,
                'api_key_prefix' => $apiKey->prefix,
            ];
        } elseif ($request->user() !== null) {
            $metadata = ['user_id' => $request->user()->getKey()];
        }

        ApiRequestLog::query()->create([
            'organization_id' => $organization?->id,
            'api_key_id' => $apiKey?->id,
            'request_id' => $requestId,
            'method' => $request->method(),
            'path' => '/'.ltrim($request->path(), '/'),
            'route_name' => $route?->getName(),
            'status' => $statusCode,
            'latency_ms' => max(0, (int) round((hrtime(true) - $startedAt) / 1_000_000)),
            'response_bytes' => $bytes,
            'billable' => $organization !== null && $statusCode < 400,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 1000, ''),
            'metadata' => $metadata,
            'occurred_on' => now(config('azshrtr.usage_timezone', 'UTC'))->toDateString(),
            'created_at' => now(),
        ]);
    }

    private function exceptionStatus(?Throwable $exception): int
    {
        if ($exception instanceof ValidationException) {
            return 422;
        }

        if ($exception instanceof AuthenticationException) {
            return 401;
        }

        if ($exception instanceof AuthorizationException) {
            return 403;
        }

        if ($exception instanceof ModelNotFoundException) {
            return 404;
        }

        if ($exception instanceof HttpExceptionInterface) {
            return $exception->getStatusCode();
        }

        return 500;
    }

    private function organization(Request $request, mixed $routeValue): ?Organization
    {
        if ($routeValue instanceof Organization) {
            return $routeValue;
        }

        if (is_string($routeValue) && $routeValue !== '') {
            return Organization::query()->find($routeValue);
        }

        $input = $request->input('organization_id');
        if (is_string($input) && $input !== '') {
            return Organization::query()->find($input);
        }

        return null;
    }
}
