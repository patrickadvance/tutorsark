<?php

namespace Database\Seeders\Auth\Passport;

use Illuminate\Database\Seeder;
use App\Models\Auth\Passport\Client;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class ClientSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create a personal access client using Laravel Passport if it doesn't exist
        if (! Client::where('grant_types', 'personal_access')->exists()) {
            // Create a personal access client using the factory
            Client::factory()->asPersonalAccessTokenClient()->create([
                'name' => config('app.name'),
                'redirect_uris' => [],
            ]);
        }
    }
}
