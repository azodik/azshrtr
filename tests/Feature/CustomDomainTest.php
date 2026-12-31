<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\InteractsWithApi;
use Tests\TestCase;

class CustomDomainTest extends TestCase
{
    use InteractsWithApi;
    use RefreshDatabase;

    #[Test]
    public function verified_custom_domain_serves_short_links(): void
    {
        config(['azshrtr.domains.dns_verify' => false]);

        $this->createOrganizationContext();
        $this->actingAsApiOwner();

        $domainId = $this->postJson($this->orgPath('domains'), [
            'hostname' => 'go.brand-test.com',
        ])
            ->assertCreated()
            ->json('domain.id');

        $this->postJson($this->orgPath('domains/'.$domainId.'/verify'))
            ->assertOk()
            ->assertJsonPath('domain.status', 'verified');

        $link = $this->postJson($this->orgPath('links'), [
            'destination_url' => 'https://example.com/branded',
            'domain_id' => $domainId,
        ])
            ->assertCreated()
            ->json('link');

        $this->assertStringStartsWith('https://go.brand-test.com/', $link['short_url']);

        $this->get('http://go.brand-test.com/'.$link['code'])
            ->assertRedirect('https://example.com/branded');
    }

    #[Test]
    public function unverified_custom_domain_is_rejected_for_new_links(): void
    {
        $this->createOrganizationContext();
        $this->actingAsApiOwner();

        $domainId = $this->postJson($this->orgPath('domains'), [
            'hostname' => 'pending.brand-test.com',
        ])
            ->assertCreated()
            ->json('domain.id');

        $this->postJson($this->orgPath('links'), [
            'destination_url' => 'https://example.com/pending',
            'domain_id' => $domainId,
        ])->assertUnprocessable();
    }
}
