@extends('layouts.docs')

@section('title', 'Configuration — azshrtr docs')
@section('meta_description', 'Configure Azshrtr with .env: app URL, MariaDB, database drivers, product limits, billing, custom domains, OAuth, and scheduling.')

@section('docs')
    <p class="lead">
        Copy <code>.env.example</code> to <code>.env</code>, then run <code>php artisan azshrtr:setup</code>.
        These are the variables that matter in day-to-day operation.
    </p>

    <h2>Application</h2>
    <table>
        <thead>
            <tr>
                <th>Variable</th>
                <th>Notes</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><code>APP_URL</code></td>
                <td>Public URL used for short links, claim links, and redirects.</td>
            </tr>
            <tr>
                <td><code>APP_FORCE_URL</code></td>
                <td>Set <code>true</code> in Compose when the published port differs from the container port.</td>
            </tr>
            <tr>
                <td><code>APP_ENV</code> / <code>APP_DEBUG</code></td>
                <td>Use <code>production</code> and <code>false</code> in production.</td>
            </tr>
            <tr>
                <td><code>SANCTUM_STATEFUL_DOMAINS</code></td>
                <td>Comma-separated hosts allowed for console cookie auth, without the scheme.</td>
            </tr>
            <tr>
                <td><code>SESSION_SECURE_COOKIE</code></td>
                <td><code>true</code> on HTTPS. The console login needs it for secure cookies.</td>
            </tr>
        </tbody>
    </table>

    <h2>Database</h2>
    <p><strong>MariaDB</strong> is the documented default. SQLite is supported only for local demos and PHPUnit.</p>
    <pre><code>DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=azshrtr
DB_USERNAME=root
DB_PASSWORD=</code></pre>
    <p>Compose exposes MariaDB on host port <code>3307</code> with database, user, and password <code>azshrtr</code>.</p>

    <h2>Cache, queue, session</h2>
    <p>Defaults work on shared hosting without Redis:</p>
    <pre><code>CACHE_STORE=database
QUEUE_CONNECTION=database
SESSION_DRIVER=database</code></pre>
    <p>
        On a VPS or in Docker you can switch any of them to <code>redis</code> with
        <code>REDIS_HOST</code> and <code>REDIS_PORT</code>.
    </p>
    <p>
        <code>AZSHRTR_CRON_QUEUE=true</code> (default) drains the queue every minute through the scheduler using
        <code>queue:work --stop-when-empty --max-time=50</code>. Set it to <code>false</code> when a supervised worker is running.
    </p>

    <h2>Product</h2>
    <table>
        <thead>
            <tr>
                <th>Variable</th>
                <th>Default</th>
                <th>Notes</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><code>AZSHRTR_DOMAIN_ROOT</code></td>
                <td><code>azshrtr.com</code></td>
                <td>Hostname for the primary short-link domain (local: <code>azshrtr.test</code>).</td>
            </tr>
            <tr>
                <td><code>AZSHRTR_DEMO_ENABLED</code></td>
                <td><code>false</code></td>
                <td>Enables the read-only demo account and <code>/console/demo</code>. Seed with <code>ConsoleDemoSeeder</code>.</td>
            </tr>
            <tr>
                <td><code>AZSHRTR_GUEST_LINK_TTL_MINUTES</code></td>
                <td><code>30</code></td>
                <td>Expiry window for anonymous homepage links.</td>
            </tr>
            <tr>
                <td><code>AZSHRTR_USAGE_TIMEZONE</code></td>
                <td><code>UTC</code></td>
                <td>Calendar month boundary for Free plan link and QR counters.</td>
            </tr>
            <tr>
                <td><code>AZSHRTR_CUSTOM_DOMAIN_CNAME_TARGET</code></td>
                <td><code>customers.azshrtr.com</code></td>
                <td>CNAME target shown for custom domains.</td>
            </tr>
            <tr>
                <td><code>AZSHRTR_DOMAIN_DNS_VERIFY</code></td>
                <td><code>true</code></td>
                <td>Verify ownership by checking live TXT records when Cloudflare SaaS is off.</td>
            </tr>
        </tbody>
    </table>

    <h2>Billing (Dodo Payments)</h2>
    <p>Self-hosting: leave billing disabled and usage is unlimited.</p>
    <pre><code>AZSHRTR_BILLING_ENABLED=false
AZSHRTR_BILLING_CURRENCY=USD</code></pre>
    <p>Azshrtr Cloud: enable billing, then sync the yearly Pro product and webhook:</p>
    <pre><code>php artisan setup:dodo --webhook=https://azshrtr.com/api/v1/webhooks/dodo</code></pre>
    <table>
        <thead>
            <tr>
                <th>Variable</th>
                <th>Notes</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><code>DODO_PAYMENTS_API_KEY</code></td>
                <td>Required when billing is enabled.</td>
            </tr>
            <tr>
                <td><code>DODO_PAYMENTS_WEBHOOK_SECRET</code></td>
                <td>Verifies signatures on <code>POST /api/v1/webhooks/dodo</code>.</td>
            </tr>
            <tr>
                <td><code>DODO_PAYMENTS_ENVIRONMENT</code></td>
                <td><code>test_mode</code> or live.</td>
            </tr>
            <tr>
                <td><code>DODO_PAYMENTS_BASE_URL</code></td>
                <td>Defaults to <code>https://test.dodopayments.com</code> in test mode.</td>
            </tr>
            <tr>
                <td><code>DODO_PRODUCT_PRO</code></td>
                <td>Yearly Pro product id written by <code>setup:dodo</code>.</td>
            </tr>
            <tr>
                <td><code>DODO_PAYMENTS_RETURN_URL</code></td>
                <td>Supports the <code>{organization_id}</code> placeholder.</td>
            </tr>
        </tbody>
    </table>
    <p>See <a href="{{ route('docs.show', ['page' => 'billing']) }}">Billing</a> for plan limits and cancellation behavior.</p>

    <h2>Custom domains</h2>
    <pre><code>CLOUDFLARE_CUSTOM_HOSTNAMES_ENABLED=false
# CLOUDFLARE_API_TOKEN=
# CLOUDFLARE_ZONE_ID=
# CLOUDFLARE_CUSTOM_HOSTNAME_SSL_METHOD=txt</code></pre>
    <p>
        With Cloudflare for SaaS enabled, adding a domain creates a Custom Hostname and stores CNAME, ownership, and SSL instructions.
        Without it, verification falls back to DNS TXT.
        Details: <a href="{{ route('docs.show', ['page' => 'custom-domains']) }}">Custom domains</a>.
    </p>

    <h2>Console social login</h2>
    <p>Leave blank to disable. Redirect URIs:</p>
    <ul>
        <li>Google → <code>{APP_URL}/console/auth/google/callback</code></li>
        <li>GitHub → <code>{APP_URL}/console/auth/github/callback</code></li>
    </ul>
    <pre><code>CONSOLE_GOOGLE_CLIENT_ID=
CONSOLE_GOOGLE_CLIENT_SECRET=
CONSOLE_GITHUB_CLIENT_ID=
CONSOLE_GITHUB_CLIENT_SECRET=</code></pre>

    <h2>Mail and analytics</h2>
    <p>
        The default mailer is <code>log</code>. Configure SMTP for password resets and usage alerts in production.
        Optional tags — <code>GOOGLE_SITE_VERIFICATION</code>, <code>GOOGLE_TAG_MANAGER_ID</code>, and
        <code>GOOGLE_ANALYTICS_ID</code> — load only when set.
    </p>

    <h2>Scheduler</h2>
    <pre><code>* * * * * cd /path/to/azshrtr &amp;&amp; php artisan schedule:run &gt;&gt; /dev/null 2&gt;&amp;1</code></pre>
    <ul>
        <li><code>links:purge-expired</code> — every minute</li>
        <li><code>queue:work --stop-when-empty</code> — every minute when <code>AZSHRTR_CRON_QUEUE=true</code></li>
        <li><code>billing:apply-cancellations</code> — hourly</li>
        <li><code>domains:sync-cloudflare</code> — hourly</li>
        <li><code>api-logs:aggregate</code> — hourly (rolls raw hits older than 24h into aggregates)</li>
        <li><code>audit:prune</code>, <code>api-logs:prune</code>, <code>clicks:prune</code> — daily, batched, plan retention (Free: audit/API 7d, clicks 30d; Pro: audit/API 90d, clicks 365d)</li>
    </ul>

    <h2>Preflight</h2>
    <pre><code>php artisan azshrtr:launch-check</code></pre>
    <p>
        Checks PHP extensions, database connectivity, and billing environment, then reminds you about cron.
        The complete list of variables lives in the repository's <code>.env.example</code>.
    </p>
@endsection
