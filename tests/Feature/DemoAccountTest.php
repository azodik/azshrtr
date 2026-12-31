<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\OrganizationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DemoAccountTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function demo_login_is_unavailable_by_default(): void
    {
        $this->postJson('/api/v1/auth/demo')->assertNotFound();
    }

    #[Test]
    public function demo_login_signs_in_the_demo_account_and_blocks_writes(): void
    {
        config()->set('azshrtr.demo.enabled', true);

        $demo = User::factory()->create([
            'email' => 'demo@azshrtr.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        app(OrganizationService::class)->createForUser($demo, 'Demo Workspace');

        $this->postJson('/api/v1/auth/demo')
            ->assertOk()
            ->assertJsonPath('user.email', 'demo@azshrtr.com');

        $this->getJson('/api/v1/auth/me')->assertOk();

        $this->postJson('/api/v1/organizations', ['name' => 'Blocked'])
            ->assertForbidden();
    }
}
