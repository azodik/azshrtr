@extends('layouts.marketing')

@section('title', 'Azshrtr — Short links, QR codes, and API tracing you can own')
@section('meta_description', 'Open-source URL shortener and QR platform with scoped API keys, request-level API usage tracing, custom domains, and analytics. Shorten anonymously, claim into a workspace, or self-host forever.')
@section('og_title', 'Azshrtr — Short links and QR with request-level API tracing')
@section('og_description', 'Shorten anonymously, claim into a workspace, or self-host. Every API call carries a request ID and a persisted trace with latency, status, and billing.')
@section('canonical', url('/'))

@php
    /** @var array{short_url: string, destination_url: string, expires_at: ?string, claim_url: string, qr_svg: string}|null $shorten */
    $shorten = session('shorten');
    $demoHost = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'azshrtr.com';
    $ttl = (int) config('azshrtr.guest_link_ttl_minutes');
@endphp

@section('content')
<section class="relative overflow-hidden border-b border-mist">
    <div class="mkt-hero-plane absolute inset-0" aria-hidden="true"></div>
    <div class="mkt-hero-grid absolute inset-0 opacity-40" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -right-24 top-24 h-80 w-80 rounded-full bg-teal/10 blur-3xl" aria-hidden="true"></div>

    <div class="mkt-shell relative grid gap-14 py-16 lg:grid-cols-[1.05fr_0.95fr] lg:items-center lg:py-24">
        <div>
            <p class="inline-flex items-center gap-2 rounded-full border border-teal/20 bg-teal/5 px-3 py-1.5 text-xs font-semibold tracking-wide text-teal-deep">
                <span class="size-1.5 rounded-full bg-teal" aria-hidden="true"></span>
                Azshrtr · {{ $ttl }}-minute guest links · {{ $demoHost }}
            </p>

            <h1 class="mt-6 max-w-3xl font-display text-4xl font-extrabold leading-[1.06] tracking-tight text-ink sm:text-5xl lg:text-[3.6rem]">
                Short links that stay <span class="text-teal">fast, visible,</span> and yours.
            </h1>
            <p class="mt-6 max-w-xl text-lg leading-relaxed text-ink-soft/80">
                Paste a URL and get a short link with a matching QR — no account needed. Claim it into a workspace to keep it forever, manage your own domains, and trace every API request with latency, status, and billing classification.
            </p>

            <form
                id="hero-shorten"
                class="az-shortener-motion mt-9 w-full max-w-xl"
                action="{{ route('shorten') }}"
                method="post"
                aria-label="Shorten a URL"
                data-shorten-form
            >
                @csrf
                <label for="destination" class="sr-only">Destination URL</label>
                <div class="mkt-cmdbar">
                    <input
                        id="destination"
                        name="url"
                        type="url"
                        required
                        value="{{ old('url', $shorten['destination_url'] ?? '') }}"
                        placeholder="https://azshrtr.com/very/long/path"
                        autocomplete="url"
                        class="mkt-cmdbar-input"
                    >
                    <button type="submit" class="mkt-cmdbar-submit" data-shorten-submit>Shorten</button>
                </div>
                <p
                    id="shorten-error"
                    class="mt-3 text-sm font-medium text-danger {{ $errors->has('url') ? '' : 'hidden' }}"
                    role="alert"
                    data-shorten-error
                >{{ $errors->first('url') }}</p>
                <p class="mt-3 text-sm text-ink-soft/65">
                    Expires in {{ $ttl }} minutes unless claimed.
                    <a href="{{ route('console', ['any' => 'login']) }}" class="mkt-link">Sign in to keep forever</a>
                </p>
            </form>

            <div
                id="shorten-result"
                class="az-shortener-motion mt-8 grid w-full max-w-xl gap-5 rounded-2xl border border-mist bg-paper-elevated p-5 shadow-card sm:grid-cols-[7.5rem_1fr] sm:items-center {{ $shorten ? '' : 'hidden' }}"
                data-shorten-result
                data-expires-at="{{ $shorten['expires_at'] ?? '' }}"
            >
                <div class="w-[7.5rem] rounded-xl border border-mist bg-white p-2 text-ink">
                    <div class="mkt-qr-box" data-shorten-qr>{!! $shorten['qr_svg'] ?? '' !!}</div>
                </div>
                <div class="min-w-0">
                    <a
                        id="result-url"
                        href="{{ $shorten['short_url'] ?? '#' }}"
                        class="block font-display text-xl font-semibold tracking-tight break-all text-ink underline-offset-4 hover:text-teal hover:underline sm:text-2xl"
                        target="_blank"
                        rel="noopener"
                        data-shorten-url
                    >{{ $shorten['short_url'] ?? '' }}</a>
                    <p id="result-countdown" class="mt-2 text-sm text-ink-soft/65" data-shorten-countdown></p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <button
                            type="button"
                            id="copy-btn"
                            class="mkt-btn-primary px-4 py-2.5"
                            data-copy="{{ $shorten['short_url'] ?? '' }}"
                            data-shorten-copy
                        >Copy</button>
                        <a
                            href="{{ $shorten['claim_url'] ?? '#' }}"
                            class="mkt-btn-secondary px-4 py-2.5"
                            data-shorten-claim
                        >Claim this link</a>
                    </div>
                </div>
            </div>

            <div class="mt-9 flex flex-wrap items-center gap-3.5">
                <a href="{{ route('console', ['any' => 'register']) }}" class="mkt-btn-primary">
                    Start free
                </a>
                <a href="{{ route('docs.index') }}" class="mkt-btn-secondary">
                    Read the docs
                </a>
                <a href="{{ route('console', ['any' => 'demo']) }}" class="inline-flex items-center gap-1.5 px-2 py-3 text-sm font-medium text-ink-soft/70 transition-colors hover:text-ink">
                    Explore the live demo
                    <span aria-hidden="true">→</span>
                </a>
            </div>
        </div>

        <figure class="mkt-screen relative">
            <div class="flex items-center gap-1.5 border-b border-mist bg-paper-elevated px-4 py-3">
                <span class="size-2.5 rounded-full bg-danger/70" aria-hidden="true"></span>
                <span class="size-2.5 rounded-full bg-amber-400/80" aria-hidden="true"></span>
                <span class="size-2.5 rounded-full bg-teal/70" aria-hidden="true"></span>
                <span class="ml-3 truncate rounded-md bg-fog px-2 py-1 font-mono text-[10px] text-ink-soft/60">console · overview</span>
            </div>
            <div class="aspect-[16/10] overflow-hidden bg-paper">
                <img
                    src="{{ asset('images/demo/console-overview-light.png') }}"
                    alt="Azshrtr console overview with link metrics, click chart, and recent activity"
                    width="1440"
                    height="900"
                    class="h-full w-full object-cover object-top dark:hidden"
                    loading="eager"
                    decoding="async"
                >
                <img
                    src="{{ asset('images/demo/console-overview-dark.png') }}"
                    alt=""
                    width="1440"
                    height="900"
                    class="hidden h-full w-full object-cover object-top dark:block"
                    loading="eager"
                    decoding="async"
                    aria-hidden="true"
                >
            </div>
        </figure>
    </div>
</section>

<section class="border-b border-mist bg-paper-elevated">
    <div class="mkt-shell flex flex-wrap items-center justify-between gap-4 py-5 text-xs font-medium tracking-wide text-ink-soft/60 sm:gap-8">
        <span>PHP 8.5 · Laravel 13 · Node 26 · React console</span>
        <span class="hidden h-4 w-px bg-mist sm:block" aria-hidden="true"></span>
        <span>Self-host under MIT or run Azshrtr Cloud</span>
        <span class="hidden h-4 w-px bg-mist sm:block" aria-hidden="true"></span>
        <span>Designed for teams that need to measure every request</span>
    </div>
</section>

<section class="border-b border-mist bg-paper">
    <div class="mkt-shell py-16 sm:py-20 lg:py-28">
        <div class="grid gap-8 lg:grid-cols-[0.8fr_1.2fr] lg:items-end">
            <div>
                <p class="mkt-kicker">Product tour</p>
                <h2 class="mkt-title mt-3">One console for links, QR, domains, and API health.</h2>
            </div>
            <p class="mkt-lede lg:mt-0">
                Operate every workspace from the same place. Shorten links, render QR codes, verify custom domains, invite teammates, and see the exact API traffic your usage and limits are based on.
            </p>
        </div>

        <div class="mt-16 grid gap-6 lg:grid-cols-2">
            <article class="mkt-frame overflow-hidden">
                <div class="p-6 sm:p-8">
                    <p class="mkt-kicker">API usage &amp; tracing</p>
                    <h3 class="mt-2 font-display text-2xl font-semibold tracking-tight text-ink">
                        Every request leaves a trace.
                    </h3>
                    <p class="mt-3 text-[0.95rem] leading-relaxed text-ink-soft/75">
                        Filter requests by API key, method, status class, or path. Read the request ID straight from the response header, inspect latency and response size, and export CSV for reconciliation.
                    </p>
                    <div class="mt-5 flex flex-wrap gap-2 text-xs font-medium text-ink-soft/70">
                        <span class="rounded-full border border-mist bg-fog px-2.5 py-1">X-Request-Id header</span>
                        <span class="rounded-full border border-mist bg-fog px-2.5 py-1">Latency &amp; errors</span>
                        <span class="rounded-full border border-mist bg-fog px-2.5 py-1">CSV export</span>
                    </div>
                </div>
                <div class="border-t border-mist bg-fog/40 p-4 sm:p-6">
                    <div class="aspect-[16/10] overflow-hidden rounded-xl border border-mist bg-paper shadow-card">
                        <img
                            src="{{ asset('images/demo/console-api-logs-light.png') }}"
                            alt="Azshrtr console API logs with request metrics, latency and tracing"
                            width="1440"
                            height="900"
                            class="h-full w-full object-cover object-top dark:hidden"
                            loading="lazy"
                            decoding="async"
                        >
                        <img
                            src="{{ asset('images/demo/console-api-logs-dark.png') }}"
                            alt=""
                            width="1440"
                            height="900"
                            class="hidden h-full w-full object-cover object-top dark:block"
                            loading="lazy"
                            decoding="async"
                            aria-hidden="true"
                        >
                    </div>
                </div>
            </article>

            <article class="mkt-frame overflow-hidden">
                <div class="p-6 sm:p-8">
                    <p class="mkt-kicker">Links &amp; QR</p>
                    <h3 class="mt-2 font-display text-2xl font-semibold tracking-tight text-ink">
                        Shorten, claim, and share in seconds.
                    </h3>
                    <p class="mt-3 text-[0.95rem] leading-relaxed text-ink-soft/75">
                        Guest links expire in {{ $ttl }} minutes unless you claim them. Once claimed, links live in your workspace with click analytics, QR download, password protection, and custom domains.
                    </p>
                    <div class="mt-5 flex flex-wrap gap-2 text-xs font-medium text-ink-soft/70">
                        <span class="rounded-full border border-mist bg-fog px-2.5 py-1">QR with every link</span>
                        <span class="rounded-full border border-mist bg-fog px-2.5 py-1">Password links</span>
                        <span class="rounded-full border border-mist bg-fog px-2.5 py-1">Custom domains + SSL</span>
                    </div>
                </div>
                <div class="border-t border-mist bg-fog/40 p-4 sm:p-6">
                    <div class="aspect-[16/10] overflow-hidden rounded-xl border border-mist bg-paper shadow-card">
                        <img
                            src="{{ asset('images/demo/console-links-light.png') }}"
                            alt="Azshrtr links list in card view with search, filters, date range and pagination"
                            width="1440"
                            height="900"
                            class="h-full w-full object-cover object-top dark:hidden"
                            loading="lazy"
                            decoding="async"
                        >
                        <img
                            src="{{ asset('images/demo/console-links-dark.png') }}"
                            alt=""
                            width="1440"
                            height="900"
                            class="hidden h-full w-full object-cover object-top dark:block"
                            loading="lazy"
                            decoding="async"
                            aria-hidden="true"
                        >
                    </div>
                </div>
            </article>
        </div>
    </div>
</section>

<section id="features" class="relative overflow-hidden border-b border-mist bg-paper-elevated">
    <div class="pointer-events-none absolute inset-x-0 top-0 h-64 bg-gradient-to-b from-teal/[0.06] to-transparent" aria-hidden="true"></div>
    <div class="mkt-shell relative py-16 sm:py-20 lg:py-28">
        <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <p class="mkt-kicker">Everything in one platform</p>
                <h2 class="mkt-title mt-3">Built for real link workloads.</h2>
                <p class="mkt-lede">
                    Shortening at the edge, QR generation on demand, scoped API keys, and operational clarity for every call.
                </p>
            </div>
            <a href="{{ route('console', ['any' => 'demo']) }}" class="mkt-btn-secondary self-start lg:self-auto">
                Explore the demo
            </a>
        </div>

        <div class="mt-14 grid gap-4 sm:grid-cols-2 lg:grid-cols-6">
            @foreach ([
                ['icon' => 'link', 'title' => 'Anonymous & claimed links', 'body' => 'Paste a URL and share instantly. Claim guest links into a workspace before they expire to keep them forever.', 'span' => 'lg:col-span-3', 'visual' => 'link'],
                ['icon' => 'qr', 'title' => 'QR with every link', 'body' => 'SVG or PNG generated on demand with no third-party QR service. Download per link in one click.', 'span' => 'lg:col-span-3', 'visual' => 'qr'],
                ['icon' => 'key', 'title' => 'Scoped API keys', 'body' => 'Create keys with links, QR, domain, and analytics scopes. Rotate or revoke any key without touching others.', 'span' => 'lg:col-span-2', 'visual' => null],
                ['icon' => 'activity', 'title' => 'API usage & traceability', 'body' => 'Every API call receives a request ID and a persisted trace with latency, status, path, key, and response size.', 'span' => 'lg:col-span-2', 'visual' => null],
                ['icon' => 'globe', 'title' => 'Custom domains + SSL', 'body' => 'Point your own domain, verify DNS from the console, and let certificates issue and renew automatically.', 'span' => 'lg:col-span-2', 'visual' => null],
                ['icon' => 'file', 'title' => 'Analytics, audit & exports', 'body' => 'Click analytics with referrers and devices, filterable audit trails, and CSV or JSON exports for links and logs.', 'span' => 'lg:col-span-6', 'visual' => 'stats'],
            ] as $feature)
                <article @class([
                    'mkt-feature-card group',
                    $feature['span'],
                    'mkt-feature-card--wide' => $feature['visual'] === 'stats',
                ])>
                    <div class="flex items-start justify-between gap-4">
                        <span class="mkt-feature-icon" aria-hidden="true">
                            @switch($feature['icon'])
                                @case('link')
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.07 0l2.83-2.83a5 5 0 0 0-7.07-7.07L11 4.93"/><path d="M14 11a5 5 0 0 0-7.07 0L4.1 13.83a5 5 0 0 0 7.07 7.07L13 19.07"/></svg>
                                    @break
                                @case('qr')
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM18 18h3v3h-3z"/></svg>
                                    @break
                                @case('key')
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="15" r="4"/><path d="m11 12 8-8 3 3-3 3-2-2-3 3"/></svg>
                                    @break
                                @case('activity')
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h4l2.5-7 5 14L17 12h4"/></svg>
                                    @break
                                @case('globe')
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"/></svg>
                                    @break
                                @default
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9Z"/><path d="M14 3v6h6M8 13h8M8 17h5"/></svg>
                            @endswitch
                        </span>
                        <span class="mkt-feature-index">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    </div>

                    <div @class(['flex flex-1 flex-col', 'lg:flex-row lg:items-center lg:gap-8' => $feature['visual'] === 'stats'])>
                        <div @class(['min-w-0', 'lg:max-w-md' => $feature['visual'] === 'stats'])>
                            <h3 class="mt-5 font-display text-lg font-semibold tracking-tight text-ink sm:text-xl">
                                {{ $feature['title'] }}
                            </h3>
                            <p class="mt-2.5 text-[0.95rem] leading-relaxed text-ink-soft/70">
                                {{ $feature['body'] }}
                            </p>
                        </div>

                        @if ($feature['visual'] === 'link')
                            <div class="mt-6 space-y-2 rounded-xl border border-mist/70 bg-paper-elevated/70 p-3 font-mono text-xs">
                                <p class="flex items-center justify-between gap-3 rounded-lg bg-teal/10 px-3 py-2 text-teal-deep">
                                    <span class="truncate">azshrtr.com/launch</span>
                                    <span class="shrink-0 font-sans text-[0.65rem] font-semibold tracking-wide uppercase">Copy</span>
                                </p>
                                <p class="flex items-center gap-2 px-3 py-1 text-ink-soft/70">
                                    <span class="text-teal">↳</span>
                                    <span class="truncate">https://docs.azshrtr.com/releases/v0.0.2</span>
                                </p>
                            </div>
                        @elseif ($feature['visual'] === 'qr')
                            <div class="mt-6 flex items-center gap-4 rounded-xl border border-mist/70 bg-paper-elevated/70 p-3">
                                <svg class="size-16 shrink-0 rounded-lg bg-paper p-1 text-ink" viewBox="0 0 21 21" fill="currentColor" aria-hidden="true">
                                    <path d="M0 0h7v7H0zM1 1v5h5V1zM2 2h3v3H2zM14 0h7v7h-7zM15 1v5h5V1zM16 2h3v3h-3zM0 14h7v7H0zM1 15v5h5v-5zM2 16h3v3H2zM8 0h2v2H8zM10 2h2v2h-2zM8 4h2v3H8zM11 8h2v2h-2zM14 8h3v2h-3zM18 8h3v3h-3zM0 8h3v2H0zM4 9h3v2H4zM8 11h2v2H8zM11 11h3v3h-3zM16 11h2v2h-2zM19 11h2v3h-2zM8 14h2v2H8zM11 15h2v2h-2zM14 14h2v3h-2zM17 15h2v2h-2zM9 17h3v2H9zM13 18h3v3h-3zM17 18h2v2h-2zM19 20h2v1h-2z"/>
                                </svg>
                                <div class="min-w-0">
                                    <p class="font-mono text-xs text-ink">/launch.svg</p>
                                    <p class="mt-1 text-xs text-ink-soft/70">SVG or PNG · generated on demand</p>
                                </div>
                            </div>
                        @elseif ($feature['visual'] === 'stats')
                            <div class="mt-6 grid grid-cols-3 gap-2 lg:mt-0 lg:min-w-[16rem]">
                                @foreach ([['14.8k', 'Clicks tracked'], ['142 ms', 'p95 latency'], ['100%', 'CSV exports']] as [$value, $label])
                                    <div class="rounded-xl border border-mist/70 bg-paper-elevated/70 px-3 py-3">
                                        <p class="font-display text-lg font-semibold tracking-tight text-ink tabular-nums">{{ $value }}</p>
                                        <p class="mt-0.5 text-[0.7rem] text-ink-soft/65">{{ $label }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section id="api" class="relative overflow-hidden border-b border-mist bg-paper-elevated text-ink">
    <div class="pointer-events-none absolute inset-0 opacity-25" aria-hidden="true">
        <div class="absolute -left-20 top-10 h-72 w-72 rounded-full bg-teal/20 blur-3xl"></div>
        <div class="absolute -right-20 bottom-0 h-80 w-80 rounded-full bg-amber-300/20 blur-3xl"></div>
    </div>
    <div class="mkt-shell relative grid gap-12 py-16 sm:py-20 lg:grid-cols-2 lg:items-center lg:py-24">
        <div>
            <p class="font-sans text-sm font-medium tracking-wide text-teal">Developer-first by default</p>
            <h2 class="mt-3 font-display text-3xl font-bold tracking-tight text-balance text-ink sm:text-4xl">
                Integrate once. Trace everything.
            </h2>
            <p class="mt-5 max-w-xl text-base leading-relaxed text-ink-soft/75 sm:text-lg">
                Use scoped keys from the console, call the REST API, and read the request ID straight from the response. The same call appears in usage analytics with latency, status, and response size.
            </p>
            <ul class="mt-8 space-y-3 text-sm text-ink-soft/80">
                @foreach ([
                    'Create read-only keys for CI and internal dashboards',
                    'Rotate keys without exposing old credentials',
                    'Export usage, links, and audit data as CSV for billing or reviews',
                ] as $item)
                    <li class="flex gap-3">
                        <span class="mt-2 size-1.5 shrink-0 rounded-full bg-teal" aria-hidden="true"></span>
                        <span>{{ $item }}</span>
                    </li>
                @endforeach
            </ul>
            <a href="{{ route('scramble.docs.ui') }}" class="mkt-btn-secondary mt-9">
                Explore the API reference
            </a>
        </div>

        <figure class="overflow-hidden rounded-2xl border border-mist bg-paper shadow-card">
            <div class="flex items-center justify-between border-b border-mist px-5 py-3 text-xs text-ink-soft/60">
                <span class="font-mono">terminal · trace a request</span>
                <span class="inline-flex items-center gap-1.5"><span class="size-1.5 rounded-full bg-emerald-500"></span> 200 OK</span>
            </div>
            <pre class="overflow-x-auto p-5 font-mono text-[13px] leading-relaxed text-ink-soft/80"><code><span class="text-ink-soft/45"># create a short link with a scoped API key</span>
<span class="text-teal">curl</span> -X POST "{{ rtrim(config('app.url'), '/') }}/api/v1/links" \
  -H "Authorization: Bearer $AZSHRTR_KEY" \
  -H "Content-Type: application/json" \
  -d '{"destination_url":"https://azshrtr.com","title":"Launch"}'

<span class="text-ink-soft/45"># every response exposes a traceable request id</span>
<span class="text-teal">curl</span> -i "{{ rtrim(config('app.url'), '/') }}/api/v1/me" \
  -H "Authorization: Bearer $READ_ONLY_KEY"

<span class="text-ink-soft/55">x-request-id: 4e8c1c8f-...</span>
<span class="text-ink-soft/55">{"data":{"organization":{...},"usage":{...}}}</code></pre>
        </figure>
    </div>
</section>

<section id="deploy" class="relative overflow-hidden border-b border-mist bg-fog/60">
    <div class="pointer-events-none absolute -right-24 top-0 h-72 w-72 rounded-full bg-teal/[0.06] blur-3xl" aria-hidden="true"></div>
    <div class="mkt-shell py-16 sm:py-20 lg:py-28">
        <div class="max-w-2xl">
            <p class="mkt-kicker">Deploy your way</p>
            <h2 class="mkt-title mt-3">Run it yourself, or let us.</h2>
            <p class="mkt-lede">
                Same Azshrtr either way — Laravel on your infrastructure, or Azshrtr Cloud with managed billing and operations.
            </p>
        </div>

        <div class="mt-14 grid gap-6 lg:grid-cols-2">
            <article class="mkt-frame flex flex-col p-7 sm:p-9">
                <p class="mkt-kicker">Self-hosted</p>
                <h3 class="mt-3 font-display text-2xl font-semibold tracking-tight text-ink">
                    Your infrastructure. MIT forever.
                </h3>
                <p class="mt-4 text-[0.95rem] leading-relaxed text-ink-soft/70">
                    Composer, Docker, or Compose. MariaDB and an optional Redis. Turn off cloud billing with a single environment flag when you stay on-prem.
                </p>
                <ul class="mt-7 space-y-3 text-sm text-ink-soft/80">
                    @foreach (['PHP 8.5 · Laravel 13 · Node 26', 'Docker multi-arch images', 'No vendor lock-in'] as $item)
                        <li class="flex gap-3">
                            <span class="mt-[0.45rem] size-1.5 shrink-0 rounded-full bg-teal" aria-hidden="true"></span>
                            <span>{{ $item }}</span>
                        </li>
                    @endforeach
                </ul>
                <div class="mkt-terminal mt-8 p-4 text-xs leading-loose">
                    <p><span class="prompt">$</span> git clone https://github.com/azodik/azshrtr.git</p>
                    <p><span class="prompt">$</span> cd azshrtr &amp;&amp; composer install</p>
                    <p><span class="prompt">$</span> php artisan azshrtr:setup</p>
                    <p><span class="prompt">*</span> * * * * php artisan schedule:run</p>
                </div>
                <a href="{{ route('docs.show', ['page' => 'install']) }}" class="mkt-btn-secondary mt-8 self-start">
                    Self-host guide
                </a>
            </article>

            <article class="mkt-frame flex flex-col p-7 sm:p-9">
                <p class="mkt-kicker">Azshrtr Cloud</p>
                <h3 class="mt-3 font-display text-2xl font-semibold tracking-tight text-ink">
                    Operations handled. Billing transparent.
                </h3>
                <p class="mt-4 text-[0.95rem] leading-relaxed text-ink-soft/70">
                    Managed infrastructure with Free and Pro plans. Every API call is traced and visible in the same usage dashboard your team uses for control.
                </p>
                <ul class="mt-7 space-y-3 text-sm text-ink-soft/80">
                    @foreach (['Free to start — $20/year Pro', 'Usage and API request exports', 'Custom domains with automatic SSL'] as $item)
                        <li class="flex gap-3">
                            <span class="mt-[0.45rem] size-1.5 shrink-0 rounded-full bg-teal" aria-hidden="true"></span>
                            <span>{{ $item }}</span>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('pricing') }}" class="mkt-btn-secondary mt-8 self-start">
                    View pricing
                </a>
            </article>
        </div>
    </div>
</section>

<section id="faq" class="border-b border-mist bg-paper">
    <div class="mkt-shell py-16 sm:py-20 lg:py-28">
        <div class="grid gap-10 lg:grid-cols-[0.85fr_1.15fr] lg:gap-16">
            <div class="lg:sticky lg:top-28 lg:self-start">
                <p class="mkt-kicker">Questions, answered</p>
                <h2 class="mkt-title mt-3">Short links and API tracing, without the mystery.</h2>
                <p class="mt-5 max-w-md text-[0.95rem] leading-relaxed text-ink-soft/75">
                    Everything about self-hosting, usage tracing, guest links, and plans — condensed.
                </p>
                <div class="mt-8 rounded-2xl border border-mist bg-paper-elevated p-5 shadow-card">
                    <div class="flex items-center gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-teal/10 text-teal">
                            <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/></svg>
                        </span>
                        <p class="font-display text-base font-semibold text-ink">Still deciding?</p>
                    </div>
                    <p class="mt-3 text-sm leading-relaxed text-ink-soft/75">
                        Go deeper in the docs — setup details, billing, and API behavior.
                    </p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <a href="{{ route('docs.show', ['page' => 'faq']) }}" class="mkt-btn-secondary !px-4 !py-2 text-xs">Docs FAQ</a>
                        <a href="{{ route('docs.show', ['page' => 'billing']) }}" class="mkt-btn-secondary !px-4 !py-2 text-xs">Billing guide</a>
                        <a href="{{ route('docs.show', ['page' => 'install']) }}" class="mkt-btn-secondary !px-4 !py-2 text-xs">Install guide</a>
                    </div>
                </div>
            </div>
            <div class="space-y-3">
                @foreach ([
                    ['q' => 'Is self-hosting free?', 'a' => 'Yes. Self-hosting is free forever under MIT. Set AZSHRTR_BILLING_ENABLED=false when you run your own infrastructure. Azshrtr Cloud is optional and billed by monthly plan.'],
                    ['q' => 'Can I trace every API call for billing?', 'a' => 'Yes. Azshrtr records API request metadata including organization, API key, method, path, status, latency, response size, and request ID. Usage and log endpoints expose filters and CSV exports.'],
                    ['q' => 'Do guest links expire?', 'a' => 'Guest links live for a short claim window (default 30 minutes). Claim them into a workspace to keep them forever with analytics and QR downloads.'],
                    ['q' => 'Which customization options are supported?', 'a' => 'Custom domains with automatic SSL, password-protected links, QR downloads, and scoped API keys are included on Pro.'],
                ] as $item)
                    <details class="mkt-faq-item group" @if ($loop->first) open @endif>
                        <summary class="mkt-faq-summary">
                            <span class="mkt-faq-num">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="min-w-0 flex-1 font-display text-base font-semibold text-ink sm:text-[1.05rem]">{{ $item['q'] }}</span>
                            <span class="mkt-faq-plus" aria-hidden="true">+</span>
                        </summary>
                        <div class="mkt-faq-body">
                            <p>{{ $item['a'] }}</p>
                        </div>
                    </details>
                @endforeach
            </div>
        </div>
    </div>
</section>

<section class="bg-paper">
    <div class="mkt-shell py-16 sm:py-24">
        <div class="mkt-cta">
            <div class="mkt-cta-glow" aria-hidden="true"></div>
            <div class="relative grid gap-10 px-6 py-12 sm:px-12 sm:py-16 lg:grid-cols-[1.15fr_0.85fr] lg:items-center">
                <div>
                    <p class="mkt-kicker">Ready when you are</p>
                    <h2 class="mt-4 font-display text-4xl font-bold tracking-tight text-ink sm:text-5xl">
                        Short links with full API visibility.
                    </h2>
                    <p class="mt-5 max-w-xl text-lg leading-relaxed text-ink-soft/75">
                        Open-source short links. Cloud when you want operations handled.
                    </p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <a href="{{ route('console', ['any' => 'demo']) }}" class="mkt-btn-primary">
                            Try the live demo
                        </a>
                        <a href="{{ route('console', ['any' => 'register']) }}" class="mkt-btn-secondary">
                            Open console
                        </a>
                    </div>
                    <ul class="mt-7 flex flex-wrap gap-x-6 gap-y-2 text-xs font-medium text-ink-soft/70">
                        <li class="flex items-center gap-2"><span class="size-1.5 rounded-full bg-teal" aria-hidden="true"></span>MIT self-hosting</li>
                        <li class="flex items-center gap-2"><span class="size-1.5 rounded-full bg-teal" aria-hidden="true"></span>Request traces on every call</li>
                        <li class="flex items-center gap-2"><span class="size-1.5 rounded-full bg-teal" aria-hidden="true"></span>Custom domains &amp; QR</li>
                    </ul>
                </div>
                <div class="mkt-cta-trace" aria-hidden="true">
                    <div class="flex items-center justify-between gap-3 text-[0.7rem] font-medium tracking-wide text-ink-soft/60 uppercase">
                        <span>Live request trace</span>
                        <span class="inline-flex items-center gap-1.5 text-[0.7rem] text-success"><span class="size-1.5 rounded-full bg-success"></span>201</span>
                    </div>
                    <p class="mt-4 font-mono text-[0.8rem] text-ink"><span class="text-teal">POST</span> /api/v1/links</p>
                    <dl class="mt-4 grid grid-cols-2 gap-3 text-[0.72rem]">
                        <div class="rounded-lg border border-mist/80 bg-paper/70 px-3 py-2">
                            <dt class="text-ink-soft/60">Latency</dt>
                            <dd class="mt-0.5 font-mono text-sm text-ink">24 ms</dd>
                        </div>
                        <div class="rounded-lg border border-mist/80 bg-paper/70 px-3 py-2">
                            <dt class="text-ink-soft/60">Billable</dt>
                            <dd class="mt-0.5 font-mono text-sm text-ink">true</dd>
                        </div>
                    </dl>
                    <p class="mt-4 truncate rounded-lg border border-mist/80 bg-paper/70 px-3 py-2 font-mono text-[0.72rem] text-ink-soft">
                        X-Request-Id: req_9f2c…
                    </p>
                    <p class="mt-4 flex items-center justify-between rounded-lg bg-teal/10 px-3 py-2 font-mono text-[0.78rem] text-teal-deep">
                        <span>https://azshrtr.com/launch</span>
                        <span class="text-[0.68rem] font-sans font-semibold">COPY</span>
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
