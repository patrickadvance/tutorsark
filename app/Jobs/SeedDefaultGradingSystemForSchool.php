<?php

namespace App\Jobs;

use App\Models\School;
use App\Modules\School\ResultManagement\Models\GradingScale;
use App\Modules\School\ResultManagement\Models\GradingSystem;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SeedDefaultGradingSystemForSchool implements ShouldQueue
{
    use Queueable;

    /**
     * Predefined grading systems and their scales to create for every new school.
     * Position is ordered from highest min_score downward (best grade = 1).
     */
    private array $systems = [
        [
            'name'        => 'WAEC / NECO Standard',
            'description' => 'West African Examinations Council grading scale (9-point system).',
            'is_active'   => true,
            'scales'      => [
                ['grade' => 'A1', 'min_score' => 75, 'max_score' => 100, 'grade_point' => 4.00, 'remark' => 'Excellent',     'position' => 1],
                ['grade' => 'B2', 'min_score' => 70, 'max_score' => 74,  'grade_point' => 3.50, 'remark' => 'Very Good',     'position' => 2],
                ['grade' => 'B3', 'min_score' => 65, 'max_score' => 69,  'grade_point' => 3.25, 'remark' => 'Good',          'position' => 3],
                ['grade' => 'C4', 'min_score' => 60, 'max_score' => 64,  'grade_point' => 3.00, 'remark' => 'Credit',        'position' => 4],
                ['grade' => 'C5', 'min_score' => 55, 'max_score' => 59,  'grade_point' => 2.75, 'remark' => 'Credit',        'position' => 5],
                ['grade' => 'C6', 'min_score' => 50, 'max_score' => 54,  'grade_point' => 2.50, 'remark' => 'Credit',        'position' => 6],
                ['grade' => 'D7', 'min_score' => 45, 'max_score' => 49,  'grade_point' => 2.00, 'remark' => 'Pass',          'position' => 7],
                ['grade' => 'E8', 'min_score' => 40, 'max_score' => 44,  'grade_point' => 1.50, 'remark' => 'Pass',          'position' => 8],
                ['grade' => 'F9', 'min_score' =>  0, 'max_score' => 39,  'grade_point' => 0.00, 'remark' => 'Fail',          'position' => 9],
            ],
        ],
        [
            'name'        => 'Letter Grade (A – F)',
            'description' => 'Simple five-band letter grade system.',
            'is_active'   => true,
            'scales'      => [
                ['grade' => 'A', 'min_score' => 70, 'max_score' => 100, 'grade_point' => 4.00, 'remark' => 'Excellent',     'position' => 1],
                ['grade' => 'B', 'min_score' => 60, 'max_score' => 69,  'grade_point' => 3.00, 'remark' => 'Good',          'position' => 2],
                ['grade' => 'C', 'min_score' => 50, 'max_score' => 59,  'grade_point' => 2.00, 'remark' => 'Average',       'position' => 3],
                ['grade' => 'D', 'min_score' => 40, 'max_score' => 49,  'grade_point' => 1.00, 'remark' => 'Below Average', 'position' => 4],
                ['grade' => 'F', 'min_score' =>  0, 'max_score' => 39,  'grade_point' => 0.00, 'remark' => 'Fail',          'position' => 5],
            ],
        ],
    ];

    public function __construct(protected School $school)
    {
        //
    }

    public function handle(): void
    {
        $this->school->run(function () {
            $sessionTeamId = getPermissionsTeamId();
            setPermissionsTeamId($this->school->id);

            try {
                foreach ($this->systems as $systemData) {
                    $scales = $systemData['scales'];
                    unset($systemData['scales']);

                    $system = GradingSystem::firstOrCreate(
                        ['name' => $systemData['name']],
                        array_merge($systemData, ['school_id' => $this->school->id]),
                    );

                    foreach ($scales as $scaleData) {
                        GradingScale::firstOrCreate(
                            ['grading_system_id' => $system->id, 'grade' => $scaleData['grade']],
                            array_merge($scaleData, [
                                'school_id'         => $this->school->id,
                                'grading_system_id' => $system->id,
                            ]),
                        );
                    }
                }
            } finally {
                setPermissionsTeamId($sessionTeamId);
            }
        });
    }
}
