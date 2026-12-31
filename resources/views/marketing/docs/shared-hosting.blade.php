@extends('layouts.docs')

@section('title', 'Shared hosting — azshrtr docs')
@section('meta_description', 'Run Azshrtr on shared hosting with 1-minute cron and database queue.')

@section('docs')
    <p>Redis is optional. Defaults use database drivers for cache, queue, and session.</p>
    <p>
        On some shared hosting, the document root is <code>public_html/</code>.
        After each deploy, sync Laravel’s <code>public/</code> with
        <code>./scripts/sync-public-to-public-html.sh</code>
        (or run <code>./deploy.sh</code>, which does this automatically).
    </p>

    <h2 class="font-display pt-2 text-xl font-semibold text-ink">Deploy</h2>
    <pre><code>cd ~/domains/your-domain.com
./deploy.sh
# optional:
#   PHP_CLI=/opt/alt/php85/usr/bin/php ./deploy.sh
#   SKIP_PUBLIC_HTML_SYNC=1 ./deploy.sh
#   SKIP_SCHEDULER_CRON=1 ./deploy.sh     # print control-panel cron only</code></pre>

    <h2 class="font-display pt-6 text-xl font-semibold text-ink">Cron (control panel)</h2>
    <p>
        Some shared-hosting control panels do <strong class="font-medium text-ink">not</strong> run cron jobs through a shell,
        so <code>cd</code>, <code>&amp;&amp;</code>, and redirects break.
        Use the shipped helper every minute:
    </p>
    <pre><code>/bin/bash /home/USER/domains/your-domain.com/scripts/run-scheduler.sh</code></pre>
    <p>
        That script <code>cd</code>s into the app root, picks PHP via
        <code>PHP_CLI</code>, <code>storage/scheduler-php-cli</code>, or
        <code>PATH</code>, and appends output to
        <code>storage/logs/scheduler.log</code>.
    </p>
    <p>Optional — pin the PHP binary once (absolute path from the host):</p>
    <pre><code>echo /opt/alt/php85/usr/bin/php > storage/scheduler-php-cli</code></pre>

    <h2 class="font-display pt-6 text-xl font-semibold text-ink">Cron (shell / VPS)</h2>
    <pre><code>* * * * * cd /path/to/azshrtr && php artisan schedule:run >> /dev/null 2>&1
# or:
* * * * * /bin/bash /path/to/azshrtr/scripts/run-scheduler.sh</code></pre>

    <p>Set <code>AZSHRTR_CRON_QUEUE=true</code> so the scheduler drains the queue each minute with <code>queue:work --stop-when-empty --max-time=50</code>.</p>
    <p>Point the web root at <code>public/</code>. Run <code>php artisan azshrtr:launch-check</code> before go-live.</p>
@endsection
