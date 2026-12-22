<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OtpLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Only config is set, as in production where env() is null once config is cached.
        config(['app.admin_email' => 'admin@example.com']);
        Http::fake(['api.resend.com/*' => Http::response(['id' => 'test'])]);
    }

    public function test_configured_admin_email_creates_the_initial_admin_and_sends_a_code(): void
    {
        $this->post('/login/code', ['email' => 'Admin@Example.com'])
            ->assertRedirect(route('otp.verify'));

        $this->assertDatabaseHas('users', ['email' => 'admin@example.com', 'role' => 'admin', 'is_active' => true]);
        Http::assertSentCount(1);
    }

    public function test_unknown_email_is_rejected(): void
    {
        $this->post('/login/code', ['email' => 'stranger@example.com'])->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 0);
        Http::assertNothingSent();
    }

    public function test_deactivated_admin_email_is_rejected_without_recreating_the_account(): void
    {
        User::factory()->create(['email' => 'admin@example.com', 'role' => 'admin', 'is_active' => false]);

        $this->post('/login/code', ['email' => 'admin@example.com'])->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 1);
        Http::assertNothingSent();
    }
}
