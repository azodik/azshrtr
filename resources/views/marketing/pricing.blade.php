@extends('layouts.marketing')

@section('title', 'Pricing — azshrtr')
@section('meta_description', 'Free for 3,000 short links and 300 QR codes per month. Pro is $20/year for unlimited links, custom domains, and password protection.')

@section('content')
<section class="relative overflow-hidden border-b border-mist">
    <div class="mkt-hero-plane absolute inset-0" aria-hidden="true"></div>
    <div class="mkt-hero-grid absolute inset-0 opacity-40" aria-hidden="true"></div>
    <div class="mkt-shell relative py-16 sm:py-20 lg:py-24">
        <div class="max-w-2xl">
            <p class="mkt-kicker">Pricing</p>
            <h1 class="mkt-title mt-3">Free to start. $20 a year to go Pro.</h1>
            <p class="mkt-lede">
                Start Free on Azshrtr Cloud. Upgrade to Pro when you need unlimited usage, custom domains, and password-protected links.
                Self-host with billing off for unlimited local use —
                <a href="{{ route('docs.show', ['page' => 'billing']) }}" class="mkt-link">how billing works</a>.
            </p>
        </div>
    </div>
</section>

<section class="border-b border-mist bg-paper">
    <div class="mkt-shell py-14 sm:py-20">
        <div class="grid gap-6 lg:grid-cols-2">
            <article class="mkt-frame flex min-w-0 flex-col p-7 sm:p-9">
                <div class="flex items-center justify-between gap-4">
                    <h2 class="font-display text-2xl font-semibold tracking-tight text-ink">Free</h2>
                    <span class="rounded-full border border-mist bg-fog px-3 py-1 text-xs font-semibold text-ink-soft/70">No credit card</span>
                </div>
                <p class="mt-6 font-display text-4xl font-bold tracking-tight text-ink">$0</p>
                <p class="mt-2 text-sm text-ink-soft/70">Everything you need to start shortening.</p>
                <ul class="mt-8 space-y-3 text-sm text-ink-soft/80">
                    @foreach ([
                        '3,000 short URLs / month',
                        '300 QR generations / month',
                        'API within caps (2 keys)',
                        'Import / export',
                        '7-day audit · 30-day click retention',
                    ] as $feature)
                        <li class="flex gap-3">
                            <span class="mt-[0.45rem] size-1.5 shrink-0 rounded-full bg-teal" aria-hidden="true"></span>
                            <span>{{ $feature }}</span>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-10 pt-2">
                    <a href="{{ url('/console/register?plan=free') }}" class="mkt-btn-secondary w-full sm:w-auto">Get started Free</a>
                    <p class="mt-3 text-sm text-ink-soft/65">
                        Already have an account?
                        <a href="{{ url('/console/login?plan=free') }}" class="mkt-link">Sign in</a>
                    </p>
                </div>
            </article>

            <article class="mkt-frame relative flex min-w-0 flex-col p-7 sm:p-9" style="border-color: color-mix(in oklab, var(--color-teal) 45%, transparent);">
                <div class="flex items-center justify-between gap-4">
                    <h2 class="font-display text-2xl font-semibold tracking-tight text-teal-deep">Pro</h2>
                    <span class="rounded-full bg-teal/10 px-3 py-1 text-xs font-semibold text-teal-deep">Most popular</span>
                </div>
                <p class="mt-6 font-display text-4xl font-bold tracking-tight text-ink">
                    $20<span class="ml-1 text-base font-medium text-ink-soft/60">/year</span>
                </p>
                <p class="mt-2 text-sm text-ink-soft/70">Billed yearly only. Cancel anytime.</p>
                <ul class="mt-8 space-y-3 text-sm text-ink-soft/80">
                    @foreach ([
                        'Unlimited short URLs & QR',
                        'Custom domains + SSL',
                        'Password-protected links',
                        '20 API keys · higher limits',
                        '90-day audit · 365-day click retention',
                    ] as $feature)
                        <li class="flex gap-3">
                            <span class="mt-[0.45rem] size-1.5 shrink-0 rounded-full bg-teal" aria-hidden="true"></span>
                            <span>{{ $feature }}</span>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-10 pt-2">
                    <a href="{{ url('/console/register?plan=pro') }}" class="mkt-btn-primary w-full sm:w-auto">Get started Pro</a>
                    <p class="mt-3 text-sm text-ink-soft/65">
                        Already have an account?
                        <a href="{{ url('/console/login?plan=pro') }}" class="mkt-link">Sign in</a>
                    </p>
                </div>
            </article>
        </div>
    </div>
</section>

<section class="bg-paper-elevated">
    <div class="mkt-shell py-14 sm:py-20">
        <div class="max-w-2xl">
            <p class="mkt-kicker">Compare</p>
            <h2 class="mkt-title mt-3">Feature comparison</h2>
            <p class="mkt-lede">Everything in Free, plus Pro unlocks domains, password links, and unlimited monthly usage.</p>
        </div>

        <div class="mt-10 overflow-x-auto rounded-2xl border border-mist bg-paper shadow-card">
            <table class="mkt-compare min-w-[32rem]">
                <thead>
                    <tr>
                        <th class="pl-5">Feature</th>
                        <th>Free</th>
                        <th class="pr-5">Pro</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ([
                        ['Price', '$0', '$20 / year'],
                        ['Short URLs / month', '3,000', 'Unlimited'],
                        ['QR / month', '300', 'Unlimited'],
                        ['Custom domains', '—', 'Yes'],
                        ['Password links', '—', 'Yes'],
                        ['API keys', '2', '20'],
                        ['Audit retention', '7 days', '90 days'],
                        ['Click retention', '30 days', '365 days'],
                    ] as [$feature, $free, $pro])
                        <tr>
                            <td class="pl-5 font-medium text-ink">{{ $feature }}</td>
                            <td>{{ $free }}</td>
                            <td class="pr-5 font-medium text-ink">{{ $pro }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
