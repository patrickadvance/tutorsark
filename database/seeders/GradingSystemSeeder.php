<?php

namespace Database\Seeders;

use App\Modules\School\ResultManagement\Models\GradingScale;
use App\Modules\School\ResultManagement\Models\GradingSystem;
use Illuminate\Database\Seeder;

class GradingSystemSeeder extends Seeder
{
    public function run(): void
    {
        $systems = [
            [
                'name'        => 'WAEC / NECO (Secondary)',
                'description' => 'West African Examinations Council grading system used for SS1–SS3. A1 (Excellent) to F9 (Fail).',
                'is_active'   => true,
                'scales'      => [
                    ['grade' => 'A1', 'min_score' => 75, 'max_score' => 100, 'grade_point' => 4.00, 'remark' => 'Excellent',         'position' => 1],
                    ['grade' => 'B2', 'min_score' => 70, 'max_score' => 74,  'grade_point' => 3.50, 'remark' => 'Very Good',         'position' => 2],
                    ['grade' => 'B3', 'min_score' => 65, 'max_score' => 69,  'grade_point' => 3.25, 'remark' => 'Good',              'position' => 3],
                    ['grade' => 'C4', 'min_score' => 60, 'max_score' => 64,  'grade_point' => 3.00, 'remark' => 'Credit',            'position' => 4],
                    ['grade' => 'C5', 'min_score' => 55, 'max_score' => 59,  'grade_point' => 2.50, 'remark' => 'Credit',            'position' => 5],
                    ['grade' => 'C6', 'min_score' => 50, 'max_score' => 54,  'grade_point' => 2.00, 'remark' => 'Credit',            'position' => 6],
                    ['grade' => 'D7', 'min_score' => 45, 'max_score' => 49,  'grade_point' => 1.50, 'remark' => 'Pass',              'position' => 7],
                    ['grade' => 'E8', 'min_score' => 40, 'max_score' => 44,  'grade_point' => 1.00, 'remark' => 'Pass',              'position' => 8],
                    ['grade' => 'F9', 'min_score' => 0,  'max_score' => 39,  'grade_point' => 0.00, 'remark' => 'Fail',              'position' => 9],
                ],
            ],
            [
                'name'        => 'Standard Primary (100%)',
                'description' => 'Percentage-based grading for Primary 1–6. Distinction, Credit, Pass, and Fail bands.',
                'is_active'   => true,
                'scales'      => [
                    ['grade' => 'A',  'min_score' => 80, 'max_score' => 100, 'grade_point' => 4.00, 'remark' => 'Distinction',       'position' => 1],
                    ['grade' => 'B',  'min_score' => 65, 'max_score' => 79,  'grade_point' => 3.00, 'remark' => 'Credit',            'position' => 2],
                    ['grade' => 'C',  'min_score' => 50, 'max_score' => 64,  'grade_point' => 2.00, 'remark' => 'Pass',              'position' => 3],
                    ['grade' => 'D',  'min_score' => 40, 'max_score' => 49,  'grade_point' => 1.00, 'remark' => 'Below Average',     'position' => 4],
                    ['grade' => 'F',  'min_score' => 0,  'max_score' => 39,  'grade_point' => 0.00, 'remark' => 'Fail',              'position' => 5],
                ],
            ],
            [
                'name'        => 'Standard Nursery / KG',
                'description' => 'Simple 3-band grading for Nursery and Kindergarten pupils.',
                'is_active'   => true,
                'scales'      => [
                    ['grade' => 'E',  'min_score' => 70, 'max_score' => 100, 'grade_point' => null, 'remark' => 'Excellent',         'position' => 1],
                    ['grade' => 'S',  'min_score' => 50, 'max_score' => 69,  'grade_point' => null, 'remark' => 'Satisfactory',      'position' => 2],
                    ['grade' => 'NI', 'min_score' => 0,  'max_score' => 49,  'grade_point' => null, 'remark' => 'Needs Improvement', 'position' => 3],
                ],
            ],
            [
                'name'        => 'Junior Secondary (JSS)',
                'description' => '5-band grading system suitable for JSS1–JSS3.',
                'is_active'   => true,
                'scales'      => [
                    ['grade' => 'A',  'min_score' => 75, 'max_score' => 100, 'grade_point' => 4.00, 'remark' => 'Excellent',         'position' => 1],
                    ['grade' => 'B',  'min_score' => 60, 'max_score' => 74,  'grade_point' => 3.00, 'remark' => 'Very Good',         'position' => 2],
                    ['grade' => 'C',  'min_score' => 50, 'max_score' => 59,  'grade_point' => 2.00, 'remark' => 'Good',              'position' => 3],
                    ['grade' => 'D',  'min_score' => 40, 'max_score' => 49,  'grade_point' => 1.00, 'remark' => 'Pass',              'position' => 4],
                    ['grade' => 'F',  'min_score' => 0,  'max_score' => 39,  'grade_point' => 0.00, 'remark' => 'Fail',              'position' => 5],
                ],
            ],
            [
                'name'        => '5-Point GPA Scale',
                'description' => 'University-style 5-point GPA scale used by some Nigerian polytechnics and higher institutions.',
                'is_active'   => true,
                'scales'      => [
                    ['grade' => 'A',  'min_score' => 70, 'max_score' => 100, 'grade_point' => 5.00, 'remark' => 'Distinction',       'position' => 1],
                    ['grade' => 'B',  'min_score' => 60, 'max_score' => 69,  'grade_point' => 4.00, 'remark' => 'Upper Credit',      'position' => 2],
                    ['grade' => 'C',  'min_score' => 50, 'max_score' => 59,  'grade_point' => 3.00, 'remark' => 'Lower Credit',      'position' => 3],
                    ['grade' => 'D',  'min_score' => 45, 'max_score' => 49,  'grade_point' => 2.00, 'remark' => 'Pass',              'position' => 4],
                    ['grade' => 'F',  'min_score' => 0,  'max_score' => 44,  'grade_point' => 0.00, 'remark' => 'Fail',              'position' => 5],
                ],
            ],
        ];

        foreach ($systems as $systemData) {
            $scales = $systemData['scales'];
            unset($systemData['scales']);

            $system = GradingSystem::withoutGlobalScopes()->updateOrCreate(
                ['name' => $systemData['name'], 'is_system' => true],
                array_merge($systemData, ['is_system' => true, 'school_id' => null])
            );

            foreach ($scales as $scaleData) {
                GradingScale::withoutGlobalScopes()->updateOrCreate(
                    ['grading_system_id' => $system->id, 'grade' => $scaleData['grade']],
                    array_merge($scaleData, ['is_system' => true, 'school_id' => null])
                );
            }
        }
    }
}

