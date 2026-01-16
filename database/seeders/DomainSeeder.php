<?php

namespace Database\Seeders;

use App\Models\Domain;
use App\Models\School;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class DomainSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (School::needed() as $school) {
            $domain = $school.'.'.env('APP_DOMAIN', 'tutorsark.com');

            if (! Domain::whereDomain($domain)->exists()) {
                $school = School::factory()->create([
                    'name' => $school,
                ]);

                $school->domains()->create([
                    'domain' => $domain,
                ]);
            }
        }
    }
}
