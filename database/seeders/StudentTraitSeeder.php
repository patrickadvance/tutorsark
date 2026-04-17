<?php

namespace Database\Seeders;

use App\Modules\School\ResultManagement\Models\StudentTrait;
use Illuminate\Database\Seeder;

class StudentTraitSeeder extends Seeder
{
    public function run(): void
    {
        $traits = [
            // ── Affective (attitudes, values, social behaviour) ───────────────
            ['category' => 'affective', 'name' => 'Punctuality',       'position' => 1],
            ['category' => 'affective', 'name' => 'Neatness',          'position' => 2],
            ['category' => 'affective', 'name' => 'Attentiveness',     'position' => 3],
            ['category' => 'affective', 'name' => 'Honesty',           'position' => 4],
            ['category' => 'affective', 'name' => 'Respect',           'position' => 5],
            ['category' => 'affective', 'name' => 'Self-Control',      'position' => 6],
            ['category' => 'affective', 'name' => 'Perseverance',      'position' => 7],
            ['category' => 'affective', 'name' => 'Cooperation',       'position' => 8],
            ['category' => 'affective', 'name' => 'Leadership',        'position' => 9],
            ['category' => 'affective', 'name' => 'Initiative',        'position' => 10],

            // ── Cognitive (knowledge, reasoning, intellectual skills) ─────────
            ['category' => 'cognitive', 'name' => 'Creativity',        'position' => 1],
            ['category' => 'cognitive', 'name' => 'Problem Solving',   'position' => 2],
            ['category' => 'cognitive', 'name' => 'Critical Thinking', 'position' => 3],
            ['category' => 'cognitive', 'name' => 'Memory Retention',  'position' => 4],
            ['category' => 'cognitive', 'name' => 'Oral Expression',   'position' => 5],
            ['category' => 'cognitive', 'name' => 'Written Expression', 'position' => 6],
            ['category' => 'cognitive', 'name' => 'Numeracy Skills',   'position' => 7],
            ['category' => 'cognitive', 'name' => 'Reading Fluency',   'position' => 8],

            // ── Psychomotor (physical skills, coordination, practical) ────────
            ['category' => 'psychomotor', 'name' => 'Handwriting',      'position' => 1],
            ['category' => 'psychomotor', 'name' => 'Drawing & Art',    'position' => 2],
            ['category' => 'psychomotor', 'name' => 'Physical Fitness', 'position' => 3],
            ['category' => 'psychomotor', 'name' => 'Sports & Games',   'position' => 4],
            ['category' => 'psychomotor', 'name' => 'Manual Dexterity', 'position' => 5],
            ['category' => 'psychomotor', 'name' => 'Tool Usage',       'position' => 6],
        ];

        foreach ($traits as $trait) {
            StudentTrait::withoutGlobalScopes()->updateOrCreate(
                [
                    'name'      => $trait['name'],
                    'category'  => $trait['category'],
                    'is_system' => true,
                ],
                [
                    'position'  => $trait['position'],
                    'is_active' => true,
                    'is_system' => true,
                    'school_id' => null,
                ]
            );
        }
    }
}
