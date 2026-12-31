@extends('layouts.docs')

@section('title', 'FAQ — azshrtr docs')
@section('meta_description', 'Frequently asked questions about Azshrtr workspaces, roles, API isolation, self-hosting, guest links, retention, and plans.')

@section('docs')
    <p class="lead">
        Short answers to the questions that come up most often. For setup specifics, see
        <a href="{{ route('docs.show', ['page' => 'install']) }}">Install</a> and
        <a href="{{ route('docs.show', ['page' => 'configuration']) }}">Configuration</a>.
    </p>

    <h2>Can one organization’s API access another organization’s data?</h2>
    <p>
        No. Product API keys are bound to one organization. Every product call — <code>/api/v1/me</code>,
        <code>/api/v1/links</code>, and the rest — uses the key’s organization, never a path parameter you can swap.
        Requesting another organization’s link id returns 404.
    </p>
    <p>
        Console (session) APIs require active membership in the <code>{organizationId}</code> from the URL.
        Non-members receive 404 rather than a peek at another workspace.
    </p>

    <h2>What can Owner, Admin, and Member do?</h2>
    <p>
        Roles apply inside a workspace. Product API keys ignore console roles and only have the scopes you grant them.
    </p>
    <table>
        <thead>
            <tr>
                <th>Capability</th>
                <th>Owner</th>
                <th>Admin</th>
                <th>Member</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Links, QR codes, domains, analytics, import/export, audit, API logs</td>
                <td>Yes</td>
                <td>Yes</td>
                <td>Yes</td>
            </tr>
            <tr>
                <td>View team roster and pending invites</td>
                <td>Yes</td>
                <td>Yes</td>
                <td>Yes (no invite links)</td>
            </tr>
            <tr>
                <td>Invite, resend, revoke, change roles, remove members</td>
                <td>Yes</td>
                <td>Yes</td>
                <td>No</td>
            </tr>
            <tr>
                <td>Create and revoke API keys</td>
                <td>Yes</td>
                <td>Yes</td>
                <td>No (can view key metadata)</td>
            </tr>
            <tr>
                <td>View plan and invoices</td>
                <td>Yes</td>
                <td>Yes</td>
                <td>Yes</td>
            </tr>
            <tr>
                <td>Checkout, cancel, or resume Pro billing</td>
                <td>Yes</td>
                <td>No</td>
                <td>No</td>
            </tr>
            <tr>
                <td>Change or remove the Owner</td>
                <td>Blocked</td>
                <td>Blocked</td>
                <td>N/A</td>
            </tr>
        </tbody>
    </table>
    <p>Admins can invite other admins. Only the Owner manages billing. Invite links are visible only to Owner and Admin.</p>

    <h2>How long are audit, API, and click logs kept?</h2>
    <p>Retention follows the workspace plan. Cron deletes old rows in batches so large tables stay healthy.</p>
    <ul>
        <li><strong>Free</strong> — audit and API logs 7 days; click analytics 30 days</li>
        <li><strong>Pro</strong> — audit and API logs 90 days; click analytics 365 days</li>
    </ul>
    <p>
        Raw product API hits older than 24 hours are rolled into hourly aggregates first
        (<code>api-logs:aggregate</code>). Both raw rows and aggregates past plan retention are removed by
        <code>api-logs:prune</code>.
    </p>

    <h2>Do I need Redis?</h2>
    <p>No. Cache, queue, and session default to the database. Redis is optional on a VPS or Docker for extra performance.</p>

    <h2>What happens to anonymous links?</h2>
    <p>
        Homepage shortening creates a guest link with a claim token and a TTL (default 30 minutes).
        Claiming it into a workspace keeps it indefinitely with analytics and QR downloads.
        Otherwise <code>links:purge-expired</code> deletes it after expiry when cron is running.
    </p>

    <h2>Can guests pick a custom slug?</h2>
    <p>Not in v1 — codes are generated automatically. Owned links can use custom domains on Pro.</p>

    <h2>Can Free workspaces use the API?</h2>
    <p>
        Yes. Owners and admins can create up to two API keys across their Free workspaces and call the API within the same
        monthly link and QR caps. Pro raises the limit to 20 keys per workspace and removes caps.
        Keys never reach another workspace’s data.
    </p>

    <h2>How does shared-hosting cron work?</h2>
    <p>
        Schedule <code>/bin/bash /path/to/azshrtr/scripts/run-scheduler.sh</code> every minute.
        Keep <code>AZSHRTR_CRON_QUEUE=true</code> unless you run a dedicated worker.
        See <a href="{{ route('docs.show', ['page' => 'shared-hosting']) }}">Shared hosting</a>.
    </p>

    <h2>Which database is supported?</h2>
    <p>MariaDB 10.11+ or a MySQL-compatible server. SQLite is intended for local demos and CI only.</p>

    <h2>How large can import and export be?</h2>
    <p>
        Imports accept up to 10,000 rows or 5MB per request (<code>AZSHRTR_IMPORT_MAX_ROWS</code> and
        <code>AZSHRTR_IMPORT_MAX_PAYLOAD_BYTES</code>). Exports stream in chunks so large workspaces do not exhaust PHP memory.
        Docker sets <code>post_max_size=12M</code>; oversized bodies return a JSON 413.
    </p>

    <h2>Where do I configure everything?</h2>
    <p>
        See <a href="{{ route('docs.show', ['page' => 'configuration']) }}">Configuration</a> and the repository’s <code>.env.example</code>.
    </p>
@endsection
