<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\Auth\MagicLinkNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MagicLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_magic_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $response = $this->post('/login/magic-link', [
            'email' => $user->email,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'A magic link has been sent to your email address.');

        Notification::assertSentTo($user, MagicLinkNotification::class);
    }

    public function test_magic_link_cannot_be_requested_with_invalid_email(): void
    {
        $response = $this->post('/login/magic-link', [
            'email' => 'nonexistent@example.com',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_user_can_authenticate_using_magic_link(): void
    {
        $user = User::factory()->create();

        $magicLinkUrl = $user->createMagicLink();

        $response = $this->get($magicLinkUrl);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_magic_link_with_invalid_signature_cannot_be_used(): void
    {
        $user = User::factory()->create();

        // Create URL without proper signature
        $response = $this->get("/login/magic-link/{$user->email}");

        $response->assertStatus(403); // Laravel returns 403 for invalid signatures
        $this->assertGuest();
    }
}
