@extends('layouts.docs')

@section('title', 'Install — azshrtr docs')
@section('meta_description', 'Install Azshrtr with Laravel Herd, bare PHP, or Docker Compose. Requirements, database, cron, and first-run setup.')

@section('docs')
    <p class="lead">
        Azshrtr is a Laravel app with a Vite console. Run it on Laravel Herd (macOS), any PHP host, or Docker Compose.
        Redis is optional — cache, queue, and sessions default to the database.
    </p>

    <h2>Requirements</h2>
    <ul>
        <li>PHP 8.5+ with <code>pdo_mysql</code>, <code>mbstring</code>, <code>openssl</code>, <code>tokenizer</code>, <code>json</code>, <code>ctype</code>, and <code>bcmath</code></li>
        <li>Composer 2 and Node.js 26+</li>
        <li>MariaDB 10.11+ (SQLite is fine for local demos and PHPUnit)</li>
        <li>Redis — optional</li>
    </ul>

    <h2>Quick start with Laravel Herd</h2>
    <pre><code>git clone https://github.com/azodik/azshrtr.git
cd azshrtr
herd link azshrtr --secure --isolate=8.5

composer install
cp .env.example .env
# Set APP_URL=https://azshrtr.test, DB_*, SANCTUM_STATEFUL_DOMAINS, AZSHRTR_DOMAIN_ROOT=azshrtr.test

php artisan azshrtr:setup
npm install &amp;&amp; npm run build</code></pre>
    <p>Open <code>https://azshrtr.test</code>. For hot reload during development, run <code>npm run dev</code>.</p>
    <div class="callout">
        <strong>What setup does:</strong> <code>php artisan azshrtr:setup</code> fills missing environment keys, generates <code>APP_KEY</code>, runs migrations, and seeds the Free/Pro plans.
        Add <code>--with-demo</code> to also create the read-only demo workspace.
    </div>

    <h2>Surfaces</h2>
    <table>
        <thead>
            <tr>
                <th>Surface</th>
                <th>URL</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Marketing + hero shortener</td>
                <td><code>{APP_URL}</code></td>
            </tr>
            <tr>
                <td>Docs</td>
                <td><code>{APP_URL}/docs</code></td>
            </tr>
            <tr>
                <td>API reference</td>
                <td><code>{APP_URL}/docs/api</code></td>
            </tr>
            <tr>
                <td>Console</td>
                <td><code>{APP_URL}/console</code></td>
            </tr>
            <tr>
                <td>Register</td>
                <td><code>{APP_URL}/console/register</code></td>
            </tr>
        </tbody>
    </table>

    <h2>PHP + web server (no Docker)</h2>
    <p>Point your Nginx or Apache document root at <code>public/</code>, then run the same Composer and setup steps.</p>
    <pre><code>composer install
cp .env.example .env
php artisan azshrtr:setup
npm install &amp;&amp; npm run build

# Local check without a vhost:
php artisan serve
# http://127.0.0.1:8000 — set APP_URL and SESSION_SECURE_COOKIE=false for plain HTTP</code></pre>
    <p>For production, <code>./deploy.sh</code> runs migrations, builds assets, and warms caches.</p>

    <h2>Docker Compose</h2>
    <p>Compose starts the app (PHP-FPM + Nginx), MariaDB 11.4, and Redis on host ports 8080, 3307, and 6381.</p>
    <pre><code>cp .env.example .env
php artisan key:generate
docker compose up --build</code></pre>
    <p>Open <a href="http://localhost:8080" rel="noopener">http://localhost:8080</a>. Compose sets <code>APP_URL=http://localhost:8080</code> and the entrypoint runs migrations automatically.</p>
    <table>
        <thead>
            <tr>
                <th>Service</th>
                <th>Details</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>App</td>
                <td><code>http://localhost:8080</code></td>
            </tr>
            <tr>
                <td>MariaDB</td>
                <td><code>127.0.0.1:3307</code> · database/user/password <code>azshrtr</code></td>
            </tr>
            <tr>
                <td>Redis</td>
                <td><code>127.0.0.1:6381</code> (internal cache/queue/session)</td>
            </tr>
        </tbody>
    </table>

    <h2>Demo account</h2>
    <p>Enable the read-only demo workspace to explore the console without touching real data.</p>
    <pre><code># .env
AZSHRTR_DEMO_ENABLED=true

php artisan db:seed --class=ConsoleDemoSeeder</code></pre>
    <p>
        Sign in with <code>demo@azshrtr.com</code> / <code>password</code>, or use
        <strong>Explore the live demo</strong> on the login page. Every write request from the demo account is blocked.
    </p>

    <h2>First account</h2>
    <p>
        Open <code>/console/register</code>. Registration creates your user and a personal organization on the Free plan.
        Guest links created on the homepage can be claimed into your workspace from their claim link.
    </p>

    <h2>Cron</h2>
    <p>A one-minute scheduler keeps expiry, queue work, and retention pruning moving.</p>
    <pre><code>* * * * * cd /path/to/azshrtr &amp;&amp; php artisan schedule:run &gt;&gt; /dev/null 2&gt;&amp;1</code></pre>
    <p>On shared hosting where shell operators are unavailable, call the helper instead:</p>
    <pre><code>/bin/bash /path/to/azshrtr/scripts/run-scheduler.sh</code></pre>
    <p>
        While developing locally without cron, run <code>php artisan schedule:work</code>.
        See <a href="{{ route('docs.show', ['page' => 'shared-hosting']) }}">Shared hosting</a> for control-panel specifics.
    </p>

    <h2>Permissions</h2>
    <pre><code>chmod -R ug+rwx storage bootstrap/cache
# or: chown -R www-data:www-data storage bootstrap/cache</code></pre>

    <h2>Before production</h2>
    <pre><code>php artisan azshrtr:launch-check
npm run build
# APP_ENV=production
# APP_DEBUG=false
# SESSION_SECURE_COOKIE=true
# Real MAIL_* for password resets</code></pre>

    <h2>Verify the install</h2>
    <ol>
        <li>Homepage loads and shortening a URL returns a short link with an expiry countdown.</li>
        <li>Opening the short link redirects to the destination.</li>
        <li>Registering in the console and claiming a guest link works.</li>
        <li><code>GET /api/v1/health</code> returns <code>ok</code> with a database check.</li>
    </ol>

    <h2>Next steps</h2>
    <ul>
        <li><a href="{{ route('docs.show', ['page' => 'configuration']) }}">Configuration</a> — every environment variable that matters</li>
        <li><a href="{{ route('docs.show', ['page' => 'custom-domains']) }}">Custom domains</a> — serve links on your own hostname</li>
        <li><a href="{{ route('docs.show', ['page' => 'billing']) }}">Billing</a> — Dodo Payments and plan limits</li>
        <li><a href="{{ route('scramble.docs.ui') }}">API reference</a> — endpoints, scopes, and request tracing</li>
    </ul>
@endsection
