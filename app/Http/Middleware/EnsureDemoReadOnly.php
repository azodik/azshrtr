<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDemoReadOnly
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            $user = $request->user();

            if ($user instanceof User && $user->email === config('azshrtr.demo.email')) {
                return response()->json([
                    'message' => 'The demo account is read-only. Sign up to make changes.',
                ], 403);
            }
        }

        return $next($request);
    }
}
