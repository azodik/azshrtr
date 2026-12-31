@extends('layouts.marketing')

@section('title', ($pageTitle ?? 'Documentation').' — Azshrtr Docs')
@section('meta_description', 'Azshrtr documentation: install, configure, API reference, custom domains, billing, and shared hosting.')
@section('og_title', ($pageTitle ?? 'Documentation').' — Azshrtr Docs')
@section('og_description', 'Azshrtr documentation for open-source short links, QR codes, and API tracing.')
@section('body_class', 'docs-page')

@section('content')
@php
    $navItems = collect($docsPages)->map(fn ($label, $slug) => ['slug' => $slug, 'title' => $label])->values();
    $currentIndex = $navItems->search(fn ($item) => $item['slug'] === $currentPage);
    $previous = $currentIndex !== false && $currentIndex > 0 ? $navItems->get($currentIndex - 1) : null;
    $next = $currentIndex !== false && $currentIndex < $navItems->count() - 1 ? $navItems->get($currentIndex + 1) : null;
    $docsVersion = \App\Support\BuildInfo::toArray()['version'];
@endphp

<div id="docs-root" data-docs-root>
    <header class="docs-header">
        <div class="docs-header-inner">
            <div class="flex min-w-0 items-center">
                <a href="{{ route('home') }}" class="docs-brand" aria-label="azshrtr home">
                    <img src="{{ asset('images/mark.svg') }}?v=3" alt="" width="32" height="32">
                    <span>azshrtr</span>
                </a>
                <span class="docs-brand-divider" aria-hidden="true">/</span>
                <a href="{{ route('docs.index') }}" class="docs-brand-section">Docs</a>

                <nav class="docs-header-nav" aria-label="Documentation sections">
                    <a href="{{ route('docs.show', ['page' => 'install']) }}" @class(['is-active' => in_array($currentPage, ['install', 'configuration'], true)])>Documentation</a>
                    <a href="{{ route('scramble.docs.ui') }}" @class(['is-active' => $currentPage === 'api-guide'])>API reference</a>
                    <a href="{{ route('docs.show', ['page' => 'billing']) }}" @class(['is-active' => $currentPage === 'billing'])>Billing</a>
                </nav>
            </div>

            <div class="docs-header-actions">
                <span class="docs-version">v{{ $docsVersion }}</span>
                <button
                    type="button"
                    class="docs-icon-button"
                    data-docs-theme-toggle
                    aria-label="Toggle dark mode"
                    title="Toggle dark mode"
                >
                    <svg class="docs-theme-light" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z"/>
                    </svg>
                    <svg class="docs-theme-dark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <circle cx="12" cy="12" r="4"/>
                        <path stroke-linecap="round" d="M12 2v2m0 16v2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4M2 12h2m16 0h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>
                    </svg>
                </button>
                <a
                    href="{{ config('marketing.github') }}"
                    class="docs-icon-button"
                    aria-label="azshrtr on GitHub"
                    rel="noopener noreferrer"
                    target="_blank"
                >
                    <svg class="size-[1.05rem]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M12 0C5.37 0 0 5.37 0 12c0 5.3 3.44 9.8 8.21 11.39.6.11.82-.26.82-.58 0-.28-.01-1.03-.02-2.02-3.34.73-4.04-1.61-4.04-1.61-.55-1.39-1.33-1.76-1.33-1.76-1.09-.74.08-.73.08-.73 1.2.09 1.84 1.24 1.84 1.24 1.07 1.83 2.8 1.3 3.49.99.11-.78.42-1.3.76-1.6-2.67-.3-5.47-1.33-5.47-5.93 0-1.31.47-2.38 1.24-3.22-.12-.3-.54-1.52.12-3.17 0 0 1.01-.32 3.3 1.23a11.5 11.5 0 0 1 6 0c2.29-1.55 3.3-1.23 3.3-1.23.66 1.65.24 2.87.12 3.17.77.84 1.24 1.91 1.24 3.22 0 4.61-2.81 5.62-5.49 5.92.43.37.81 1.1.81 2.22 0 1.6-.01 2.89-.01 3.28 0 .32.22.7.83.58C20.56 21.8 24 17.3 24 12 24 5.37 18.63 0 12 0Z"/>
                    </svg>
                </a>
                <a href="{{ route('console') }}" class="docs-console-link">Console</a>
            </div>
        </div>
    </header>

    <div class="docs-body">
        <aside class="docs-sidebar" aria-label="Documentation navigation">
            <div class="docs-sidebar-scroll">
                <div class="docs-search-wrap">
                    <svg class="docs-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/>
                        <path stroke-linecap="round" d="m20 20-3.5-3.5"/>
                    </svg>
                    <input type="search" class="docs-search-input" placeholder="Search docs…" aria-label="Search documentation" autocomplete="off">
                    <kbd class="docs-search-kbd" aria-hidden="true">/</kbd>
                </div>
                <div class="docs-search-results hidden" data-docs-search-results></div>

                <nav class="docs-nav" data-docs-nav aria-label="Documentation">
                    <div class="docs-nav-group" data-docs-nav-group>
                        <p class="docs-nav-group-title">Documentation</p>
                        <ul class="docs-nav-list">
                            @foreach ($docsPages as $slug => $label)
                                <li data-docs-nav-item data-search="{{ strtolower($label.' documentation') }}">
                                    <a
                                        href="{{ route('docs.show', ['page' => $slug]) }}"
                                        @class(['is-active' => $currentPage === $slug])
                                        @if ($currentPage === $slug) aria-current="page" @endif
                                    >
                                        <span>{{ $label }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <p class="docs-nav-empty hidden" data-docs-search-empty>No pages match that search.</p>
                </nav>

                <div class="docs-sidebar-footer">
                    <a href="{{ config('marketing.github') }}/issues/new/choose" rel="noopener">Raise an issue</a>
                    <a href="{{ config('marketing.sponsor') }}" rel="noopener">Sponsor Azodik</a>
                </div>
            </div>
        </aside>

        <div class="docs-content-area">
            <div class="docs-content-wrap">
                <details class="docs-mobile-nav mb-5 overflow-hidden rounded-xl border border-mist bg-paper-elevated shadow-card lg:hidden" id="docs-mobile-nav">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-sm font-semibold text-ink">
                        <span>Browse documentation</span>
                        <span class="text-lg leading-none text-ink-soft/50" aria-hidden="true">+</span>
                    </summary>
                    <div class="border-t border-mist p-4">
                        <nav class="docs-nav" aria-label="Documentation mobile">
                            <ul class="docs-nav-list">
                                @foreach ($docsPages as $slug => $label)
                                    <li>
                                        <a href="{{ route('docs.show', ['page' => $slug]) }}" @class(['is-active' => $currentPage === $slug])>
                                            <span>{{ $label }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </nav>
                    </div>
                </details>

                <details class="docs-mobile-toc mb-6 overflow-hidden rounded-xl border border-mist bg-paper-elevated shadow-card xl:hidden" data-docs-toc-wrap>
                    <summary class="cursor-pointer list-none px-4 py-3 text-sm font-semibold text-ink">On this page</summary>
                    <nav class="docs-toc border-t border-mist p-4" data-docs-toc aria-label="On this page mobile"></nav>
                </details>

                <div class="docs-breadcrumb">
                    <a href="{{ route('docs.index') }}">Docs</a>
                    <span aria-hidden="true">/</span>
                    <span>{{ $pageTitle }}</span>
                </div>

                <article id="docs-article" class="docs-prose min-w-0">
                    <h1>{{ $pageTitle }}</h1>
                    @yield('docs')
                </article>

                @if ($previous || $next)
                    <nav class="mt-12 grid gap-3 border-t border-mist pt-6 sm:grid-cols-2" aria-label="Documentation pagination">
                        @if ($previous)
                            <a href="{{ route('docs.show', ['page' => $previous['slug']]) }}" class="docs-pagination-card">
                                <span class="docs-pagination-label">Previous</span>
                                <span class="docs-pagination-title">← {{ $previous['title'] }}</span>
                            </a>
                        @else
                            <span></span>
                        @endif
                        @if ($next)
                            <a href="{{ route('docs.show', ['page' => $next['slug']]) }}" class="docs-pagination-card sm:text-right">
                                <span class="docs-pagination-label">Next</span>
                                <span class="docs-pagination-title">{{ $next['title'] }} →</span>
                            </a>
                        @endif
                    </nav>
                @endif
            </div>
        </div>

        <aside class="docs-toc-rail" aria-label="On this page">
            <div class="docs-toc-inner">
                <div class="hidden" data-docs-toc-wrap>
                    <p class="docs-toc-label">On this page</p>
                    <nav class="docs-toc mt-3" data-docs-toc aria-label="On this page"></nav>
                </div>
                <div class="docs-toc-help">
                    <p>Need a hand?</p>
                    <a href="{{ config('marketing.github') }}/issues" rel="noopener">GitHub Issues →</a>
                </div>
            </div>
        </aside>
    </div>

    <footer class="docs-footer">
        <div class="docs-footer-inner">
            <p>© {{ date('Y') }} {{ config('marketing.organization') }} · MIT licensed</p>
            <nav class="docs-footer-links" aria-label="Legal">
                <a href="{{ route('privacy') }}">Privacy</a>
                <a href="{{ route('terms') }}">Terms</a>
                <a href="{{ route('cookies') }}">Cookies</a>
            </nav>
        </div>
    </footer>
</div>
@endsection
