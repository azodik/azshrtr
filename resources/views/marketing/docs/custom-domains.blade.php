@extends('layouts.docs')

@section('title', 'Custom domains — azshrtr docs')
@section('meta_description', 'Add Pro custom short domains with Cloudflare for SaaS or DNS TXT verification, then serve links on your own hostname.')

@section('docs')
    <p class="lead">
        Pro workspaces can serve short links on their own hostname — for example <code>go.acme.com/launch</code>.
        Primary links continue to work on your root host (<code>AZSHRTR_DOMAIN_ROOT</code>).
    </p>

    <h2>How it works</h2>
    <ol>
        <li>In <strong>Console → Domains</strong>, add a hostname such as <code>go.acme.com</code>.</li>
        <li>Azshrtr generates DNS instructions: a CNAME to the configured target plus a TXT ownership record.</li>
        <li>Add those records at your DNS provider and wait for them to resolve.</li>
        <li>Click <strong>Verify</strong>. Once ownership (and SSL, when Cloudflare is enabled) checks pass, the domain is marked verified.</li>
        <li>Create links on the Domains page or pick the domain in the new-link form. Redirects resolve by the request <code>Host</code> header.</li>
    </ol>

    <h2>DNS records</h2>
    <table>
        <thead>
            <tr>
                <th>Type</th>
                <th>Name</th>
                <th>Value</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><code>CNAME</code></td>
                <td><code>go.acme.com</code></td>
                <td><code>AZSHRTR_CUSTOM_DOMAIN_CNAME_TARGET</code> (default <code>customers.azshrtr.com</code>)</td>
            </tr>
            <tr>
                <td><code>TXT</code></td>
                <td><code>_azshrtr-challenge.go.acme.com</code></td>
                <td>Verification token shown for the domain</td>
            </tr>
        </tbody>
    </table>
    <p>
        The domain detail page shows the exact records with copy buttons. Verification is only possible after the TXT record resolves
        when DNS verification is enabled.
    </p>

    <h2>Verification modes</h2>
    <h3>Cloudflare for SaaS</h3>
    <p>
        Set <code>CLOUDFLARE_CUSTOM_HOSTNAMES_ENABLED=true</code> with an API token and zone id.
        Adding a domain provisions a Custom Hostname and stores its SSL details. Pending hostnames are re-checked hourly by
        <code>domains:sync-cloudflare</code>.
        The token needs <strong>Zone → SSL and Certificates → Edit (Custom Hostnames)</strong>.
    </p>
    <h3>Direct DNS verification</h3>
    <p>
        With Cloudflare disabled, Verify performs a live DNS TXT lookup for the host and
        <code>_azshrtr-challenge.&lt;host&gt;</code>.
        You still need TLS for the hostname in front of the app — terminate it at your proxy or CDN.
    </p>

    <h2>Environment</h2>
    <pre><code>AZSHRTR_DOMAIN_ROOT=azshrtr.com
AZSHRTR_CUSTOM_DOMAIN_CNAME_TARGET=customers.azshrtr.com
AZSHRTR_DOMAIN_DNS_VERIFY=true
CLOUDFLARE_CUSTOM_HOSTNAMES_ENABLED=false
CLOUDFLARE_API_TOKEN=
CLOUDFLARE_ZONE_ID=
CLOUDFLARE_CUSTOM_HOSTNAME_SSL_METHOD=txt</code></pre>

    <h2>Troubleshooting</h2>
    <ul>
        <li><strong>Verification keeps failing:</strong> confirm the TXT record at <code>_azshrtr-challenge.&lt;host&gt;</code> and allow time for propagation.</li>
        <li><strong>404 on the custom host:</strong> the host must belong to the same organization as the link and the domain must be verified.</li>
        <li><strong>Link creation rejects the domain:</strong> only verified domains can be assigned to new links.</li>
    </ul>
@endsection
