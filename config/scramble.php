<?php

use App\Support\OpenApi\ApiKeySecurityStrategy;
use Dedoc\Scramble\OpenApiVersion;

return [
    /*
     * Which routes to document. String or array form; use Scramble::routes() for custom selection.
     *
     * 'api_path' => [
     *     'include' => 'api',
     *     'exclude' => ['api/internal'],
     * ],
     *
     * Without *, patterns match path segments (api matches api and api/users, not apiary).
     * With *, Str::is is used (e.g. api/v*).
     *
     * One static include → default server is /{include} and paths are stripped (/users).
     * Multiple includes or wildcards → server defaults to / and paths stay full (/api/users).
     * Override with `servers`, or use Scramble::registerApi() for separate bases.
     */
    'api_path' => 'api',

    /*
     * Your API domain. By default, app domain is used. This is also a part of the default API routes
     * matcher, so when implementing your own, make sure you use this config if needed.
     */
    'api_domain' => null,

    /*
     * The path where your OpenAPI specification will be exported.
     */
    'export_path' => 'api.json',

    /*
     * Cache configuration for the generated OpenAPI document.
     *
     * Use `scramble:cache` to warm the cache and `scramble:clear` to invalidate it.
     */
    'cache' => [
        'key' => 'scramble.openapi',
        'store' => 'file',
    ],

    /*
     * OpenAPI version of the resulting document.
     */
    'openapi_version' => OpenApiVersion::V3_1,

    'info' => [
        /*
         * API version.
         */
        'version' => trim((string) @file_get_contents(base_path('VERSION'))) ?: '0.0.1',

        /*
         * Description rendered on the home page of the API documentation (`/docs/api`).
         */
        'description' => implode("\n\n", [
            'REST API for managing Azshrtr short links, QR codes, custom domains, API keys, usage traces, members, billing, and imports/exports.',
            'All endpoints are served under `/api/v1`. Requests and responses are JSON unless noted otherwise. Every API response includes an `X-Request-Id` header that can be used to correlate the request with usage traces and audit logs.',
            '### Authentication',
            'Product endpoints accept an organization API key as a Bearer token: `Authorization: Bearer az_live_...` or `az_test_...`. Create keys in the console under **API keys** and grant scopes such as `links:read`, `links:write`, `qr:write`, `domains:read`, and `analytics:read`. Organization console endpoints use the authenticated console session.',
            'In this reference, open **Auth Required** on any request, enter your API key, and use **Test** to send the request.',
            '### Usage tracing',
            'Every API call is persisted with organization, API key, method, path, route name, status, latency, response size, billable flag, IP, and user agent. Use `GET /api/v1/organizations/{organizationId}/api-request-logs` for filterable traces, `/metrics` for aggregate usage, and `/export` for CSV or JSON.',
            '### Scopes',
            'API keys can carry the scopes `links:read`, `links:write`, `qr:write`, `domains:read`, and `analytics:read`.',
            '### Core endpoints',
            '- `GET /api/v1/me` — organization, plan, and usage\n- `POST /api/v1/links` — create a short link\n- `GET /api/v1/links` — list short links\n- `GET /api/v1/links/{id}` — show a short link\n- `PATCH /api/v1/links/{id}` — update a short link\n- `DELETE /api/v1/links/{id}` — delete a short link\n- `GET /api/v1/links/{id}/clicks` — click analytics\n- `POST /api/v1/webhooks/dodo` — billing webhooks\n- `GET /api/v1/health` — liveness',
            '### Organization resources',
            'Organization-scoped resources live under `/api/v1/organizations/{organizationId}/` (links, QR, domains, members, API keys, billing, import/export, audit, and request logs).',
            '### Machine-readable specs',
            '- OpenAPI JSON: `/docs/api.json`\n- OpenAPI YAML: `/openapi.yaml`',
            '### Example request',
            "```bash\ncurl -X POST \"https://azshrtr.com/api/v1/links\" \\\n  -H \"Authorization: Bearer az_test_...\" \\\n  -H \"Content-Type: application/json\" \\\n  -H \"Accept: application/json\" \\\n  -d '{\"destination_url\":\"https://azshrtr.com\",\"title\":\"Launch\"}'\n```",
        ]),
    ],

    'ui' => [
        'title' => 'Azshrtr API reference',
    ],

    /*
     * Load Scramble's development tools on documentation pages. An explicit
     * SCRAMBLE_DEV_TOOLS value takes precedence over APP_DEBUG.
     */
    'dev_tools' => [
        'enabled' => env('SCRAMBLE_DEV_TOOLS', env('APP_DEBUG', false)),
    ],

    'renderer' => 'scalar',

    'renderers' => [
        /*
         * Stoplight Elements config options: https://docs.stoplight.io/docs/elements/b074dc47b2826-elements-configuration-options
         */
        'elements' => [
            'view' => 'scramble::docs',
            'theme' => 'light',
            'hideTryIt' => false,
            'hideSchemas' => false,
            'logo' => '',
            'tryItCredentialsPolicy' => 'include',
            'layout' => 'responsive',
            'router' => 'hash',
        ],
        /*
         * Scalar API reference config options: https://scalar.com/products/api-references/configuration
         */
        'scalar' => [
            'view' => 'scramble::scalar',
            'cdn' => 'https://cdn.jsdelivr.net/npm/@scalar/api-reference',
            'theme' => 'laravel',
            'proxyUrl' => 'https://proxy.scalar.com',
            'darkMode' => false,
            'showDeveloperTools' => 'never',
            'agent' => ['disabled' => true],
            'credentials' => 'include',
            'authentication' => [
                'preferredSecurityScheme' => 'bearerAuth',
            ],
            'customCss' => ".t-doc__sidebar::before { content: 'azshrtr'; display: flex; align-items: center; height: 36px; margin: 14px 16px 6px; padding-left: 42px; background: url('/images/mark.svg') no-repeat left center / 32px auto; font-family: 'Clash Display', ui-sans-serif, system-ui, sans-serif; font-size: 18px; font-weight: 600; letter-spacing: -0.02em; color: var(--scalar-color-1, #0f172a); }",
        ],
        'fabric' => [
            'view' => 'scramble::fabric',
        ],
    ],

    /*
     * The list of servers of the API. By default, when `null`, server URL will be created from
     * `scramble.api_path` and `scramble.api_domain` config variables. When providing an array, you
     * will need to specify the local server URL manually (if needed).
     *
     * Example of non-default config (final URLs are generated using Laravel `url` helper):
     *
     * ```php
     * 'servers' => [
     *     'Live' => 'api',
     *     'Prod' => 'https://scramble.dedoc.co/api',
     * ],
     * ```
     */
    'servers' => null,

    /**
     * Determines how Scramble stores the descriptions of enum cases.
     * Available options:
     * - 'description' – Case descriptions are stored as the enum schema's description using table formatting.
     * - 'extension' – Case descriptions are stored in the `x-enumDescriptions` enum schema extension.
     *
     *    @see https://redocly.com/docs-legacy/api-reference-docs/specification-extensions/x-enum-descriptions
     * - false - Case descriptions are ignored.
     */
    'enum_cases_description_strategy' => 'description',

    /**
     * Determines how Scramble stores the names of enum cases.
     * Available options:
     * - 'names' – Case names are stored in the `x-enumNames` enum schema extension.
     * - 'varnames' - Case names are stored in the `x-enum-varnames` enum schema extension.
     * - false - Case names are not stored.
     */
    'enum_cases_names_strategy' => false,

    /**
     * Whether to generate descriptions for enum cases that have no PHPDoc comment from name.
     * Available options:
     * - 'title' - Case names are converted to Title Case, e.g. `PendingReview`, `pendingReview` and
     *   `pending_review` all become "Pending Review".
     * - 'sentence' - Case names are converted to sentence case, e.g. `PendingReview`, `pendingReview` and
     *   `pending_review` all become "Pending review".
     * - 'as_is' - Cases names are documented as description as is.
     * - false - Case names are not stored as description.
     *
     * Where the descriptions are stored is controlled by `enum_cases_description_strategy`.
     */
    'enum_cases_auto_description_strategy' => false,

    /**
     * When Scramble encounters deep objects in query parameters, it flattens the parameters so the generated
     * OpenAPI document correctly describes the API. Flattening deep query parameters is relevant until
     * OpenAPI 3.2 is released and query string structure can be described properly.
     *
     * For example, this nested validation rule describes the object with `bar` property:
     * `['foo.bar' => ['required', 'int']]`.
     *
     * When `flatten_deep_query_parameters` is `true`, Scramble will document the parameter like so:
     * `{"name":"foo[bar]", "schema":{"type":"int"}, "required":true}`.
     *
     * When `flatten_deep_query_parameters` is `false`, Scramble will document the parameter like so:
     *  `{"name":"foo", "schema": {"type":"object", "properties":{"bar":{"type": "int"}}, "required": ["bar"]}, "required":true}`.
     */
    'flatten_deep_query_parameters' => true,

    'middleware' => [
        'web',
    ],

    'extensions' => [],

    'security_strategy' => ApiKeySecurityStrategy::class,

    /*
     * Automatically document API security (OpenAPI `security` / `securitySchemes`) based on route
     * middleware.
     *
     * Disabled by default. Uncomment the line below to enable `MiddlewareAuthSecurityStrategy`.
     * When at least one documented route uses middleware matching the configured patterns (by default
     * `auth` and `auth:*`), bearer auth is applied globally. Routes without matching middleware are
     * marked as public (`security: []`).
     *
     * Set to `null` explicitly to disable. If you already configure security manually via
     * `afterOpenApiGenerated` / `extendOpenApi`, keep this disabled to avoid duplicate schemes.
     *
     * Customize with a class-string or [class, options]:
     *
     * 'security_strategy' => [
     *     \Dedoc\Scramble\SecurityDocumentation\MiddlewareAuthSecurityStrategy::class,
     *     [
     *         'middleware' => ['auth', 'auth:*'],
     *         'scheme' => \Dedoc\Scramble\Support\Generator\SecurityScheme::http('bearer'),
     *     ],
     * ],
     */
    // 'security_strategy' => \Dedoc\Scramble\SecurityDocumentation\MiddlewareAuthSecurityStrategy::class,
];
