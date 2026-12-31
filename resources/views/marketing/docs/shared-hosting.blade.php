@extends('layouts.docs')

@section('title', 'Shared hosting — azshrtr docs')
@section('meta_description', 'Deploy Azshrtr on shared hosting with a public_html web root, one-minute control-panel cron, and database queue.')

@section('docs')
    <p class="lead">
        Shared hosting usually means a <code>public_html</code> document root and a control-panel cron that cannot run shell chains.
        Azshrtr ships helpers for both. Redis is optional — the database drivers are the defaults.
    </p>

    <h2>Deploy</h2>
    <p>
        Upload or clone the app outside <code>public_html</code>, then let the deploy script build, migrate, warm caches, and mirror
        <code>public/</code> into <code>public_html/</code>.
    </p>
    <pre><code>cd ~/domains/your-domain.com
./deploy.sh

# Optional overrides:
#   PHP_CLI=/opt/alt/php85/usr/bin/php ./deploy.sh
#   SKIP_PUBLIC_HTML_SYNC=1 ./deploy.sh
#   SKIP_SCHEDULER_CRON=1 ./deploy.sh</code></pre>
    <p>
        The script runs <code>scripts/sync-public-to-public-html.sh</code> via bash and recreates the
        <code>public_html/storage</code> symlink after replacing the folder. Set <code>SKIP_PUBLIC_HTML_SYNC=1</code> if your
        document root already points at <code>public/</code>.
    </p>

    <h2>Control-panel cron</h2>
    <p>
        Some control panels invoke the command without a shell, so <code>cd</code>, <code>&amp;&amp;</code>, and redirects break.
        Use the shipped wrapper as the command and schedule it every minute:
    </p>
    <pre><code>/bin/bash /home/USER/domains/your-domain.com/scripts/run-scheduler.sh</code></pre>
    <p>
        The wrapper changes into the app root, chooses PHP from <code>PHP_CLI</code>,
        <code>storage/scheduler-php-cli</code>, or <code>PATH</code>, and appends output to
        <code>storage/logs/scheduler.log</code>.
    </p>
    <p>To pin the PHP binary once:</p>
    <pre><code>echo /opt/alt/php85/usr/bin/php &gt; storage/scheduler-php-cli</code></pre>

    <h2>Shell or VPS cron</h2>
    <pre><code>* * * * * cd /path/to/azshrtr &amp;&amp; php artisan schedule:run &gt;&gt; /dev/null 2&gt;&amp;1
# or:
* * * * * /bin/bash /path/to/azshrtr/scripts/run-scheduler.sh</code></pre>
    <p>
        Keep <code>AZSHRTR_CRON_QUEUE=true</code> so the scheduler drains the queue each minute with
        <code>queue:work --stop-when-empty --max-time=50</code>.
        Use a dedicated supervisor worker instead if your host allows long-running processes, and set the flag to <code>false</code>.
    </p>

    <h2>Environment checklist</h2>
    <pre><code>APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com
DB_CONNECTION=mariadb
CACHE_STORE=database
QUEUE_CONNECTION=database
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
AZSHRTR_DOMAIN_ROOT=your-domain.com
AZSHRTR_CRON_QUEUE=true</code></pre>

    <h2>Troubleshooting</h2>
    <ul>
        <li><strong>Permission denied on deploy scripts:</strong> run <code>chmod +x deploy.sh scripts/*.sh</code> once, then redeploy.</li>
        <li><strong>Assets missing after deploy:</strong> confirm the sync step copied <code>public/build</code> into <code>public_html</code> and the web server can read it.</li>
        <li><strong>420/419 on login:</strong> check <code>APP_URL</code>, <code>SANCTUM_STATEFUL_DOMAINS</code>, and <code>SESSION_SECURE_COOKIE</code>.</li>
        <li><strong>Stale config after env edits:</strong> run <code>php artisan optimize:clear</code>, then <code>./deploy.sh</code>.</li>
    </ul>

    <h2>Go-live checks</h2>
    <ul>
        <li>Point the web root at <code>public/</code> or keep the mirrored <code>public_html/</code> in sync.</li>
        <li>Run <code>php artisan azshrtr:launch-check</code>.</li>
        <li>Confirm <code>GET /api/v1/health</code> returns <code>ok</code> with a database check.</li>
        <li>Set real <code>MAIL_*</code> credentials so password resets and invites send.</li>
    </ul>
@endsection
