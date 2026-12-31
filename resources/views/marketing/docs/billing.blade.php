@extends('layouts.docs')

@section('title', 'Billing — azshrtr docs')
@section('meta_description', 'Azshrtr Free vs Pro plans, Dodo Payments setup, webhooks, cancellations, and self-hosted unlimited mode.')

@section('docs')
    <p class="lead">
        Billing is optional. Self-host with <code>AZSHRTR_BILLING_ENABLED=false</code> for unlimited use.
        Azshrtr Cloud enables billing and enforces Free plan caps.
    </p>

    <h2>Plans</h2>
    <table>
        <thead>
            <tr>
                <th>Feature</th>
                <th>Free</th>
                <th>Pro</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Price</td>
                <td>$0</td>
                <td>$20 / year</td>
            </tr>
            <tr>
                <td>Short URLs / month</td>
                <td>3,000</td>
                <td>Unlimited</td>
            </tr>
            <tr>
                <td>QR generations / month</td>
                <td>300</td>
                <td>Unlimited</td>
            </tr>
            <tr>
                <td>Custom domains</td>
                <td>—</td>
                <td>Yes</td>
            </tr>
            <tr>
                <td>Password-protected links</td>
                <td>—</td>
                <td>Yes</td>
            </tr>
            <tr>
                <td>API keys</td>
                <td>2 (shared across Free workspaces)</td>
                <td>20 per workspace</td>
            </tr>
            <tr>
                <td>Audit retention</td>
                <td>7 days</td>
                <td>90 days</td>
            </tr>
            <tr>
                <td>Click analytics retention</td>
                <td>30 days</td>
                <td>365 days</td>
            </tr>
            <tr>
                <td>API request log retention</td>
                <td>7 days</td>
                <td>90 days</td>
            </tr>
        </tbody>
    </table>
    <div class="callout">
        Free plan link and QR caps reset each calendar month in <code>AZSHRTR_USAGE_TIMEZONE</code>.
        API keys on Free count toward one shared pool per owner across all owned Free workspaces.
    </div>

    <h2>Setup for Azshrtr Cloud</h2>
    <ol>
        <li>Set <code>AZSHRTR_BILLING_ENABLED=true</code> and <code>DODO_PAYMENTS_API_KEY</code>.</li>
        <li>Run <code>php artisan setup:dodo --webhook=https://your-host/api/v1/webhooks/dodo</code>.</li>
        <li>Confirm <code>DODO_PRODUCT_PRO</code> and the webhook secret were written to <code>.env</code>.</li>
        <li>Owners upgrade from <strong>Console → Billing</strong> through hosted checkout.</li>
    </ol>
    <pre><code>php artisan setup:dodo --webhook=https://azshrtr.com/api/v1/webhooks/dodo</code></pre>

    <h2>Subscription lifecycle</h2>
    <ul>
        <li>Successful webhooks activate Pro for the organization and record the period end.</li>
        <li>Cancelling keeps Pro active until the current period ends.</li>
        <li>At period end, <code>billing:apply-cancellations</code> returns the workspace to Free limits.</li>
        <li>Data is never deleted on downgrade. Features like custom domains and password links are gated but existing links keep redirecting.</li>
    </ul>

    <h2>Webhooks</h2>
    <p>
        Dodo sends events to <code>POST /api/v1/webhooks/dodo</code>.
        Requests are verified against <code>DODO_PAYMENTS_WEBHOOK_SECRET</code> and processed asynchronously.
        Invoices and current plan status are visible to owners and admins under Console → Billing.
    </p>

    <h2>Related</h2>
    <ul>
        <li><a href="{{ route('docs.show', ['page' => 'configuration']) }}">Configuration</a> — billing environment variables</li>
        <li><code>php artisan azshrtr:launch-check</code> — verifies billing configuration before go-live</li>
    </ul>
@endsection
