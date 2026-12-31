<?php

namespace App\Support\OpenApi;

use Dedoc\Scramble\Support\Generator\Combined\AllOf;
use Dedoc\Scramble\Support\Generator\Combined\AnyOf;
use Dedoc\Scramble\Support\Generator\MediaType;
use Dedoc\Scramble\Support\Generator\MissingValue;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Reference;
use Dedoc\Scramble\Support\Generator\RequestBodyObject;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Tag;
use Dedoc\Scramble\Support\Generator\Types\ArrayType;
use Dedoc\Scramble\Support\Generator\Types\BooleanType;
use Dedoc\Scramble\Support\Generator\Types\IntegerType;
use Dedoc\Scramble\Support\Generator\Types\NumberType;
use Dedoc\Scramble\Support\Generator\Types\ObjectType;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Dedoc\Scramble\Support\Generator\Types\Type;
use Illuminate\Support\Str;

/**
 * Adds human-readable descriptions, tag metadata, and request/response examples
 * to the Scramble-generated OpenAPI document.
 */
class ApiReferenceEnricher
{
    /** @var array<string, string> */
    private const TAG_LABELS = [
        'Analytics' => 'Analytics',
        'ApiKey' => 'API keys',
        'ApiRequestLog' => 'API request logs',
        'AuditLog' => 'Audit logs',
        'Auth' => 'Console auth',
        'Billing' => 'Billing',
        'DodoWebhook' => 'Webhooks',
        'Domain' => 'Custom domains',
        'Health' => 'Health',
        'ImportExport' => 'Import & export',
        'Link' => 'Short links (console)',
        'LinkApi' => 'Short links (API)',
        'Me' => 'Workspace summary',
        'Member' => 'Members',
        'Mfa' => 'MFA',
        'Organization' => 'Workspaces',
        'Overview' => 'Overview',
        'Passkey' => 'Passkeys',
        'Qr' => 'QR codes',
    ];

    /** @var array<string, string> */
    private const TAG_DESCRIPTIONS = [
        'Analytics' => 'Click analytics for short links: totals, series, countries, referrers, and devices.',
        'API keys' => 'Organization API keys for the console. Keys are scoped and can be revoked at any time.',
        'API request logs' => 'Request traces for every /api/v1 call: organization, key, status, latency, response size, and request id.',
        'Audit logs' => 'Workspace audit trail for link, QR, domain, member, and billing changes.',
        'Console auth' => 'Console authentication: registration, login, sessions, MFA, passkeys, and profile.',
        'Billing' => 'Plans, invoices, hosted checkout, and subscription lifecycle.',
        'Webhooks' => 'Dodo Payments webhook receiver.',
        'Custom domains' => 'Custom short domains, DNS verification, and hostname status.',
        'Health' => 'Service health checks.',
        'Import & export' => 'Bulk imports and exports for links and workspace data.',
        'Short links (console)' => 'Short links managed from the console.',
        'Short links (API)' => 'Short links managed with an organization API key (machine API).',
        'Workspace summary' => 'Current organization, plan, and usage for an API key.',
        'Members' => 'Workspace members, invitations, and roles.',
        'MFA' => 'Time-based one-time password (TOTP) MFA and recovery codes.',
        'Workspaces' => 'Workspaces the signed-in user can access.',
        'Overview' => 'Workspace overview: plan, usage meters, and recent activity.',
        'Passkeys' => 'WebAuthn passkey registration and login.',
        'QR codes' => 'QR codes generated for short links or custom content.',
    ];

    /** @var array<string, array{0:string, 1:string}> */
    private const OPERATIONS = [
        'v1.analytics' => ['Get click analytics', 'Returns click totals, time series, top countries, referrers, and devices for the workspace.'],
        'v1.overview' => ['Get workspace overview', 'Returns the current plan, usage meters, recent links, and recent audit activity.'],
        'v1.health' => ['Health check', 'Returns service status plus a database connectivity check.'],
        'v1.webhooks.dodo' => ['Dodo Payments webhook', 'Verifies the webhook signature and queues subscription and payment events.'],

        'link.index' => ['List short links', 'Returns a paginated list of short links. Supports search, sort, direction, date range, and pagination.'],
        'link.store' => ['Create a short link', 'Creates a short link in the workspace. Pass a verified custom `domain_id` to use your own hostname.'],
        'link.show' => ['Get a short link', 'Returns a single short link with its destination, click count, expiry, and short URL.'],
        'link.update' => ['Update a short link', 'Updates the title, destination, expiry, password, or disabled flag of a short link.'],
        'link.destroy' => ['Delete a short link', 'Deletes a short link from the workspace.'],
        'link.destroyMany' => ['Bulk delete short links', 'Deletes the given link ids in one request.'],
        'link.export' => ['Export short links', 'Streams the filtered link list as CSV or JSON.'],
        'link.claim' => ['Claim a guest link', 'Moves an anonymous homepage link into the signed-in workspace before it expires.'],
        'linkApi.index' => ['List short links', 'Lists short links for the API key organization. Paginated and filterable.'],
        'linkApi.store' => ['Create a short link', 'Creates a short link using the API key organization.'],
        'linkApi.show' => ['Get a short link', 'Returns a single short link owned by the API key organization.'],
        'linkApi.update' => ['Update a short link', 'Updates destination, title, expiry, password, or disabled state.'],
        'linkApi.destroy' => ['Delete a short link', 'Deletes a short link owned by the API key organization.'],
        'linkApi.clicks' => ['List link clicks', 'Returns click analytics for a single link.'],
        'product.me' => ['Get current organization', 'Returns the organization, plan, and current-month usage for the API key.'],

        'apiKey.index' => ['List API keys', 'Lists API keys with metadata and last-used timestamps. Secrets are never returned.'],
        'apiKey.store' => ['Create an API key', 'Creates a scoped API key. The plain-text secret is returned only in this response.'],
        'apiKey.show' => ['Get an API key', 'Returns metadata for one API key.'],
        'apiKey.destroy' => ['Revoke an API key', 'Revokes an API key immediately; it can no longer authenticate.'],
        'apiKey.destroyMany' => ['Bulk revoke API keys', 'Revokes the given API key ids.'],
        'apiKey.export' => ['Export API keys', 'Streams API key metadata as CSV or JSON.'],

        'apiRequestLog.index' => ['List API request logs', 'Returns paginated request traces. Filter by method, status, status class, key, route, request id, path, and date range.'],
        'apiRequestLog.show' => ['Get an API request log', 'Returns one request trace with request id, response size, billable flag, IP, and user agent.'],
        'apiRequestLog.metrics' => ['Get API usage metrics', 'Returns request totals, billable requests, error rate, average latency, and response bytes.'],
        'apiRequestLog.export' => ['Export API request logs', 'Streams filtered request traces as CSV or JSON.'],

        'auditLog.index' => ['List audit logs', 'Returns paginated audit entries for the workspace.'],
        'auditLog.show' => ['Get an audit log entry', 'Returns one audit entry with actor, resource, and metadata.'],
        'auditLog.export' => ['Export audit logs', 'Streams audit entries as CSV or JSON.'],

        'domain.index' => ['List custom domains', 'Lists custom domains with DNS records and verification status, plus the configured CNAME target.'],
        'domain.store' => ['Add a custom domain', 'Adds a hostname and returns the CNAME and TXT verification records.'],
        'domain.show' => ['Get a custom domain', 'Returns one domain with its DNS records and verification state.'],
        'domain.verify' => ['Verify a custom domain', 'Checks DNS or Cloudflare for the domain and marks it verified when checks pass.'],
        'domain.destroy' => ['Remove a custom domain', 'Removes a custom domain from the workspace.'],
        'domain.destroyMany' => ['Bulk remove custom domains', 'Removes the given domain ids.'],
        'domain.export' => ['Export custom domains', 'Streams domains as CSV or JSON.'],

        'qr.index' => ['List QR codes', 'Lists generated QR codes with size, format, and linked short link.'],
        'qr.store' => ['Generate a QR code', 'Generates a QR code for a linked short link or custom content and stores it for download.'],
        'qr.show' => ['Get a QR code', 'Returns QR metadata and the SVG payload.'],
        'qr.destroy' => ['Delete a QR code', 'Deletes a stored QR code.'],
        'qr.destroyMany' => ['Bulk delete QR codes', 'Deletes the given QR code ids.'],
        'qr.export' => ['Export QR codes', 'Streams QR metadata as CSV or JSON.'],
        'qr.download' => ['Download QR SVG for a link', 'Returns an SVG QR code for a short link in the workspace.'],
        'qr.downloadQr' => ['Download a QR code', 'Returns the stored SVG for a generated QR code.'],

        'billing.show' => ['Get billing status', 'Returns the current plan, subscription state, and billing configuration.'],
        'billing.invoices' => ['List invoices', 'Returns invoices for the workspace subscription.'],
        'billing.checkout' => ['Start Pro checkout', 'Creates a hosted Dodo checkout session for the yearly Pro plan.'],
        'billing.checkoutReturn' => ['Complete checkout', 'Handles the return from hosted checkout and syncs subscription state.'],
        'billing.cancel' => ['Cancel subscription', 'Cancels renewal; Pro remains active until the end of the billing period.'],
        'billing.resume' => ['Resume subscription', 'Resumes a subscription that was scheduled to cancel.'],

        'organization.index' => ['List workspaces', 'Lists organizations the signed-in user belongs to.'],
        'organization.store' => ['Create a workspace', 'Creates a new organization with the user as owner on the Free plan.'],

        'member.index' => ['List members', 'Lists workspace members with role and status.'],
        'member.show' => ['Get a member', 'Returns a single workspace member.'],
        'member.invite' => ['Invite a member', 'Creates an invitation and emails the invitee a secure accept link.'],
        'member.updateRole' => ['Update member role', 'Changes a member role between admin and member.'],
        'member.destroy' => ['Remove a member', 'Removes a member from the workspace.'],
        'member.destroyMany' => ['Bulk remove members', 'Removes the given member ids.'],
        'member.accept' => ['Accept an invitation', 'Accepts a workspace invitation using the token from the invite email.'],
        'member.export' => ['Export members', 'Streams workspace members as CSV or JSON.'],
        'member.revokeInvitation' => ['Revoke an invitation', 'Revokes a pending invitation so its link stops working.'],

        'importExport.import' => ['Import links', 'Imports up to 10,000 short-link rows or 5MB per request from a JSON payload.'],
        'importExport.export' => ['Start a workspace export', 'Creates an export job for links and related data.'],
        'importExport.download' => ['Download an export', 'Streams a completed export file.'],

        'auth.register' => ['Register an account', 'Creates a user, personal organization, and session.'],
        'auth.login' => ['Sign in', 'Signs in with email and password, or starts the MFA challenge when enabled.'],
        'auth.demoLogin' => ['Sign in to the demo', 'Starts a read-only demo session when the demo account is enabled.'],
        'auth.forgotPassword' => ['Request a password reset', 'Emails a reset link when the address matches an account.'],
        'auth.resetPassword' => ['Reset password', 'Sets a new password using a valid reset token.'],
        'auth.verifyEmail' => ['Verify email address', 'Verifies the email using the signed verification token.'],
        'auth.sendEmailOtp' => ['Send email login code', 'Emails a one-time code for passwordless sign-in.'],
        'auth.verifyEmailOtp' => ['Verify email login code', 'Signs in using the emailed one-time code.'],
        'auth.passkeyLoginOptions' => ['Start passkey login', 'Returns WebAuthn request options for passkey sign-in.'],
        'auth.passkeyLoginVerify' => ['Verify passkey login', 'Verifies a WebAuthn assertion and starts a session.'],
        'auth.logout' => ['Sign out', 'Ends the current session and revokes the token.'],
        'auth.me' => ['Get the signed-in user', 'Returns the current user profile and verification state.'],
        'auth.updateProfile' => ['Update profile', 'Updates the signed-in user name and profile fields.'],
        'auth.updatePassword' => ['Update password', 'Changes the password after confirming the current one.'],
        'auth.resendConfirmation' => ['Resend verification email', 'Sends a fresh email verification link.'],

        'mfa.status' => ['Get MFA status', 'Returns whether MFA is enabled and how many recovery codes remain.'],
        'mfa.beginSetup' => ['Start MFA setup', 'Creates a TOTP secret and provisioning URI/QR code.'],
        'mfa.confirmSetup' => ['Confirm MFA setup', 'Confirms the TOTP code and enables MFA with recovery codes.'],
        'mfa.disable' => ['Disable MFA', 'Turns off MFA after verifying the current code or password.'],
        'mfa.challenge' => ['Complete MFA challenge', 'Exchanges a valid TOTP or recovery code for a signed-in session.'],
        'mfa.regenerateRecoveryCodes' => ['Regenerate recovery codes', 'Issues a new set of MFA recovery codes.'],

        'passkey.index' => ['List passkeys', 'Lists registered passkeys for the signed-in user.'],
        'passkey.registerOptions' => ['Start passkey registration', 'Returns WebAuthn creation options for a new passkey.'],
        'passkey.register' => ['Register a passkey', 'Verifies and stores a new passkey for the signed-in user.'],
        'passkey.destroy' => ['Remove a passkey', 'Deletes a registered passkey.'],
    ];

    /** @var array<string, array<string, mixed>> */
    private const REQUEST_EXAMPLES = [
        'link.store' => ['destination_url' => 'https://example.com/launch', 'title' => 'Launch post', 'expires_at' => null],
        'link.update' => ['title' => 'Launch post (updated)', 'destination_url' => 'https://example.com/launch'],
        'linkApi.store' => ['destination_url' => 'https://example.com/launch', 'title' => 'Launch post'],
        'linkApi.update' => ['title' => 'Launch post (updated)'],
        'domain.store' => ['hostname' => 'go.example.com'],
        'apiKey.store' => ['name' => 'CI deploy key', 'scopes' => ['links:read', 'links:write']],
        'member.invite' => ['email' => 'teammate@example.com', 'role' => 'member'],
        'auth.login' => ['email' => 'owner@example.com', 'password' => 'password'],
        'auth.register' => [
            'name' => 'Owner',
            'email' => 'owner@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ],
        'auth.forgotPassword' => ['email' => 'owner@example.com'],
        'qr.store' => ['content' => 'https://example.com/launch', 'format' => 'svg', 'size' => 512],
    ];

    public function __invoke(OpenApi $document): void
    {
        $this->renameTags($document);
        $this->addTags($document);

        foreach ($document->paths as $path) {
            foreach ($path->operations as $operation) {
                $this->enrichOperation($document, $operation);
            }
        }
    }

    private function renameTags(OpenApi $document): void
    {
        $mapped = [];

        foreach ($document->tags as $tag) {
            $name = self::TAG_LABELS[$tag->name] ?? $tag->name;
            $tag->name = $name;
            $mapped[$name] = $tag;
        }

        $document->tags = array_values($mapped);

        foreach ($document->paths as $path) {
            foreach ($path->operations as $operation) {
                $operation->tags = array_map(
                    fn (string $tag): string => self::TAG_LABELS[$tag] ?? $tag,
                    $operation->tags,
                );
            }
        }
    }

    private function addTags(OpenApi $document): void
    {
        $existing = [];

        foreach ($document->tags as $tag) {
            $existing[$tag->name] = $tag;
        }

        foreach (self::TAG_DESCRIPTIONS as $name => $description) {
            $tag = $existing[$name] ?? new Tag($name);
            if ($tag->description === null || $tag->description === '') {
                $tag->description = $description;
            }
            $existing[$name] = $tag;
        }

        $document->tags = array_values($existing);
    }

    private function enrichOperation(OpenApi $document, Operation $operation): void
    {
        $id = (string) ($operation->operationId ?? '');
        [$summary, $description] = self::OPERATIONS[$id] ?? $this->fallbackCopy($operation);

        if ($operation->summary === '') {
            $operation->summary = $summary;
        }

        if ($operation->description === '') {
            $operation->description = $description;
        }

        $this->addRequestExample($document, $operation, $id);
        $this->addResponseExamples($document, $operation);
    }

    /**
     * @return array{0:string, 1:string}
     */
    private function fallbackCopy(Operation $operation): array
    {
        $label = Str::headline((string) ($operation->tags[0] ?? 'API'));

        return [Str::headline($operation->method).' '.$label, 'Performs a '.$operation->method.' request against the '.$label.' resource.'];
    }

    private function addRequestExample(OpenApi $document, Operation $operation, string $operationId): void
    {
        $body = $operation->requestBodyObject;

        if (! $body instanceof RequestBodyObject) {
            return;
        }

        $example = self::REQUEST_EXAMPLES[$operationId] ?? null;

        foreach ($body->content as $mediaType => $content) {
            if (! str_starts_with($mediaType, 'application/json')) {
                continue;
            }

            if (! $example) {
                $schema = $content instanceof MediaType ? $content->schema : $content;
                $example = $this->exampleFor($document, $schema);
            }

            if ($example === null) {
                continue;
            }

            if ($content instanceof MediaType) {
                if ($content->example instanceof MissingValue) {
                    $content->setExample($example);
                }
            } else {
                $body->content[$mediaType] = new MediaType(schema: $content, example: $example);
            }
        }
    }

    private function addResponseExamples(OpenApi $document, Operation $operation): void
    {
        foreach ($operation->responses ?? [] as $response) {
            if (! $response instanceof Response) {
                continue;
            }

            if ($response->description === '') {
                $response->description = match ((string) $response->code) {
                    '200' => 'OK',
                    '201' => 'Created',
                    '202' => 'Accepted',
                    '204' => 'No content',
                    default => 'Response',
                };
            }

            foreach ($response->content as $mediaType => $content) {
                if (! str_starts_with($mediaType, 'application/json')) {
                    continue;
                }

                $schema = $content instanceof MediaType ? $content->schema : $content;
                $example = $content instanceof MediaType && ! $content->example instanceof MissingValue
                    ? $content->example
                    : $this->exampleFor($document, $schema);

                if ($example === null) {
                    continue;
                }

                if ($content instanceof MediaType) {
                    $content->setExample($example);
                } else {
                    $response->content[$mediaType] = new MediaType(schema: $content, example: $example);
                }
            }
        }
    }

    private function exampleFor(OpenApi $document, mixed $schema, ?string $property = null, int $depth = 0): mixed
    {
        if ($schema instanceof Schema) {
            $schema = $schema->type;
        }

        if (! $schema instanceof Type || $depth > 4) {
            return null;
        }

        if ($schema instanceof Reference) {
            $resolved = $this->resolveReference($document, $schema);

            return $resolved ? $this->exampleFor($document, $resolved, $property, $depth + 1) : null;
        }

        if ($schema->enum !== []) {
            return $schema->enum[0];
        }

        if ($schema instanceof AnyOf) {
            foreach ($schema->items as $item) {
                $example = $this->exampleFor($document, $item, $property, $depth + 1);

                if ($example !== null) {
                    return $example;
                }
            }

            return null;
        }

        if ($schema instanceof AllOf) {
            $merged = [];

            foreach ($schema->items as $item) {
                $example = $this->exampleFor($document, $item, $property, $depth + 1);

                if (is_array($example)) {
                    $merged = array_merge($merged, $example);
                }
            }

            return $merged === [] ? null : $merged;
        }

        if ($schema instanceof ObjectType) {
            $result = [];

            foreach ($schema->properties as $name => $child) {
                if (! $child instanceof Type) {
                    continue;
                }

                if (in_array($name, ['password_hash', 'remember_token', 'two_factor_secret', 'mfa_secret'], true)) {
                    continue;
                }

                $result[$name] = $this->exampleFor($document, $child, $name, $depth + 1);
            }

            return $result;
        }

        if ($schema instanceof ArrayType) {
            $item = $this->exampleFor($document, $schema->items, $property, $depth + 1);

            return $item === null ? [] : [$item];
        }

        if ($schema instanceof BooleanType) {
            return match ($property) {
                'is_anonymous', 'is_disabled', 'force_password_reset' => false,
                default => true,
            };
        }

        if ($schema instanceof IntegerType) {
            return match ($property) {
                'status', 'status_code' => 200,
                'size' => 512,
                default => 1,
            };
        }

        if ($schema instanceof NumberType) {
            return 1;
        }

        if ($schema instanceof StringType) {
            return $this->stringExample((string) $property, $schema);
        }

        return null;
    }

    private function resolveReference(OpenApi $document, Reference $reference): ?Type
    {
        if ($reference->referenceType === 'schemas' && is_string($reference->fullName)) {
            $schema = $document->components->schemas[$reference->fullName] ?? null;

            if ($schema instanceof Schema) {
                return $schema->type;
            }

            return $schema instanceof Type ? $schema : null;
        }

        return null;
    }

    private function stringExample(string $name, StringType $schema): string
    {
        if ($schema->format === 'uuid' || $name === 'id' || str_ends_with($name, '_id')) {
            return '9d4f6a60-2f6e-4b1a-9a8c-7c5d1b2e3f40';
        }

        return match (true) {
            $schema->format === 'date-time', str_ends_with($name, '_at'), $name === 'occurred_on' => '2026-01-01T12:00:00+00:00',
            $schema->format === 'email', str_contains($name, 'email') => 'owner@example.com',
            $schema->format === 'uri', str_contains($name, 'url') => 'https://example.com/launch',
            $name === 'hostname' => 'go.example.com',
            $name === 'status', $name === 'status_code' => 'active',
            $name === 'code' => 'launch',
            $name === 'title', $name === 'name', str_ends_with($name, '_name') => 'Launch post',
            $name === 'path' => '/api/v1/links',
            $name === 'method' => 'POST',
            $name === 'request_id' => 'req_9f2c4a1b7d3e',
            $name === 'slug' => 'pro',
            $name === 'ip_address', $name === 'ip' => '203.0.113.10',
            $name === 'user_agent' => 'azshrtr-docs/1.0',
            $name === 'prefix' => 'az_live',
            $name === 'last_four' => '8f2c',
            $name === 'role' => 'owner',
            $name === 'destination_url' => 'https://example.com/launch',
            default => 'string',
        };
    }
}
