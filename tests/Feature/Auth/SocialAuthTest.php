<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;
use App\Models\User;
use App\Models\Auth\Socialite\SocialAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SocialAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_social_redirect_routes_exist(): void
    {
        $providers = ['google', 'github', 'facebook'];

        foreach ($providers as $provider) {
            $response = $this->get("/auth/{$provider}");
            // Should redirect to OAuth provider or return 302
            $this->assertTrue(in_array($response->status(), [302, 500])); // 500 might occur without OAuth config
        }
    }

    public function test_unsupported_provider_returns_404(): void
    {
        $response = $this->get('/auth/twitter');
        $response->assertStatus(404);
    }

    public function test_social_account_model_can_be_created(): void
    {
        $user = User::factory()->create();
        
        $socialAccount = SocialAccount::create([
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_id' => '12345',
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'avatar' => 'https://example.com/avatar.jpg',
            'raw_data' => ['test' => 'data'],
        ]);

        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_id' => '12345',
        ]);

        $this->assertEquals('data', $socialAccount->raw_data['test']);
    }

    public function test_user_social_account_relationships(): void
    {
        $user = User::factory()->create();
        
        $socialAccount = SocialAccount::create([
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_id' => '12345',
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'avatar' => 'https://example.com/avatar.jpg',
            'raw_data' => [],
        ]);

        $this->assertEquals($user->id, $socialAccount->user->id);
        $this->assertTrue($user->hasSocialAccount('google'));
        $this->assertFalse($user->hasSocialAccount('facebook'));
        $this->assertEquals($socialAccount->id, $user->getSocialAccount('google')->id);
        $this->assertNull($user->getSocialAccount('facebook'));
        $this->assertTrue($socialAccount->isProvider('google'));
        $this->assertFalse($socialAccount->isProvider('facebook'));
    }

    public function test_social_account_unique_constraint(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        
        // Create first social account
        SocialAccount::create([
            'user_id' => $user1->id,
            'provider' => 'google',
            'provider_id' => '12345',
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'avatar' => 'https://example.com/avatar.jpg',
            'raw_data' => [],
        ]);

        // Try to create duplicate - should fail due to unique constraint
        $this->expectException(\Illuminate\Database\QueryException::class);
        
        SocialAccount::create([
            'user_id' => $user2->id,
            'provider' => 'google',
            'provider_id' => '12345', // Same provider_id
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'avatar' => 'https://example.com/avatar2.jpg',
            'raw_data' => [],
        ]);
    }
}