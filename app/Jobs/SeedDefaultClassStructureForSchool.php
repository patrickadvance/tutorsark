<?php

namespace App\Jobs;

use App\Models\School;
use App\Modules\School\ClassManagement\Models\Division;
use App\Modules\School\ClassManagement\Models\SchoolClass;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SeedDefaultClassStructureForSchool implements ShouldQueue
{
    use Queueable;

    private array $catalog = [
        'nursery' => [
            'division' => ['name' => 'Nursery', 'code' => 'NUR', 'head_title' => 'Head Mistress', 'order' => 1],
            'classes'  => [
                ['name' => 'Creche',    'code' => 'NUR-1', 'level' => 1],
                ['name' => 'Nursery 1', 'code' => 'NUR-2', 'level' => 2],
                ['name' => 'Nursery 2', 'code' => 'NUR-3', 'level' => 3],
            ],
        ],
        'primary' => [
            'division' => ['name' => 'Primary', 'code' => 'PRI', 'head_title' => 'Head Teacher', 'order' => 2],
            'classes'  => [
                ['name' => 'Primary 1', 'code' => 'PRI-1', 'level' => 1],
                ['name' => 'Primary 2', 'code' => 'PRI-2', 'level' => 2],
                ['name' => 'Primary 3', 'code' => 'PRI-3', 'level' => 3],
                ['name' => 'Primary 4', 'code' => 'PRI-4', 'level' => 4],
                ['name' => 'Primary 5', 'code' => 'PRI-5', 'level' => 5],
                ['name' => 'Primary 6', 'code' => 'PRI-6', 'level' => 6],
            ],
        ],
        'junior_secondary' => [
            'division' => ['name' => 'Junior Secondary', 'code' => 'JSS', 'head_title' => 'Head of Junior School', 'order' => 3],
            'classes'  => [
                ['name' => 'JSS 1', 'code' => 'JSS-1', 'level' => 1],
                ['name' => 'JSS 2', 'code' => 'JSS-2', 'level' => 2],
                ['name' => 'JSS 3', 'code' => 'JSS-3', 'level' => 3],
            ],
        ],
        'senior_secondary' => [
            'division' => ['name' => 'Senior Secondary', 'code' => 'SSS', 'head_title' => 'Head of Senior School', 'order' => 4],
            'classes'  => [
                ['name' => 'SS 1', 'code' => 'SSS-1', 'level' => 1],
                ['name' => 'SS 2', 'code' => 'SSS-2', 'level' => 2],
                ['name' => 'SS 3', 'code' => 'SSS-3', 'level' => 3],
            ],
        ],
    ];

    public function __construct(protected School $school) {}

    public function handle(): void
    {
        $types = (array) ($this->school->school_divisions ?? []);

        if (empty($types)) {
            return;
        }

        $this->school->run(function () use ($types) {
            foreach ($types as $type) {
                $template = $this->catalog[$type] ?? null;

                if (! $template) {
                    continue;
                }

                $division = Division::firstOrCreate(
                    ['code' => $template['division']['code']],
                    array_merge($template['division'], ['school_id' => $this->school->id]),
                );

                foreach ($template['classes'] as $classData) {
                    SchoolClass::firstOrCreate(
                        ['code' => $classData['code'], 'division_id' => $division->id],
                        array_merge($classData, [
                            'school_id'   => $this->school->id,
                            'division_id' => $division->id,
                        ]),
                    );
                }
            }
        });
    }
}
