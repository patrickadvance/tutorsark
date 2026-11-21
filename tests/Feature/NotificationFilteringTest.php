<?php

use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Passport\Passport;

/**
 * @param  array{title: string, message: string, type: string, tags?: array<int, string>}  $data
 */
function createNotificationFor(User $user, array $data): void
{
    $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'App\\Notifications\\TestNotification',
        'data' => $data,
    ]);
}

beforeEach(function () {
    $this->user = User::factory()->create();

    createNotificationFor($this->user, ['title' => 'Invoice Paid', 'message' => 'Your invoice was paid.', 'type' => 'success', 'tags' => ['billing']]);
    createNotificationFor($this->user, ['title' => 'New Login', 'message' => 'A new device signed in.', 'type' => 'warning', 'tags' => ['security']]);

    Passport::actingAs($this->user);
});

it('searches notifications by title case-insensitively', function () {
    $response = $this->getJson(route('notifications.index', ['search' => 'invoice']));

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.data.title', 'Invoice Paid');
});

it('searches notifications by message', function () {
    $response = $this->getJson(route('notifications.index', ['search' => 'device']));

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.data.title', 'New Login');
});

it('filters notifications by type', function () {
    $response = $this->getJson(route('notifications.index', ['type' => 'warning']));

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.data.type', 'warning');
});

it('filters notifications by tag', function () {
    $response = $this->getJson(route('notifications.index', ['tag' => 'billing']));

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.data.title', 'Invoice Paid');
});
