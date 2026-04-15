<?php

namespace Database\Seeders;

use App\Modules\School\FeesManagement\Models\FeeType;
use Illuminate\Database\Seeder;

class FeeTypeSeeder extends Seeder
{
    /**
     * Seed the common Nigerian school fee type catalog.
     * These are system-wide fee types visible to all schools.
     * Schools may still create their own custom fee types.
     */
    public function run(): void
    {
        $feeTypes = [
            // ── Core academic ──────────────────────────────────────────────────
            ['name' => 'Tuition Fee',            'code' => 'TUITION',       'description' => 'Core academic tuition charges'],
            ['name' => 'Registration Fee',        'code' => 'REG',           'description' => 'Annual student registration charge'],
            ['name' => 'Admission Fee',           'code' => 'ADMISSION',     'description' => 'One-time new-student admission charge'],
            ['name' => 'Exam Fee',                'code' => 'EXAM',          'description' => 'Internal and external examination charges'],
            ['name' => 'WAEC / NECO Fee',         'code' => 'WAEC_NECO',     'description' => 'WAEC / NECO registration and scratch card charges'],
            ['name' => 'JAMB / UTME Fee',         'code' => 'JAMB',          'description' => 'JAMB / UTME registration charges'],
            ['name' => 'Lesson / Tutorial Fee',   'code' => 'TUTORIAL',      'description' => 'Extra lessons and tutorial classes'],
            ['name' => 'Result Scratch Card',     'code' => 'SCRATCH_CARD',  'description' => 'Result checking scratch card charges'],

            // ── Levies & infrastructure ────────────────────────────────────────
            ['name' => 'Development Levy',        'code' => 'DEV_LEVY',      'description' => 'School infrastructure and development charges'],
            ['name' => 'PTA Levy',                'code' => 'PTA',           'description' => 'Parent-Teacher Association levy'],
            ['name' => 'Generator Levy',          'code' => 'GENERATOR',     'description' => 'Power / generator maintenance levy'],
            ['name' => 'Water Levy',              'code' => 'WATER',         'description' => 'Water supply and sanitation levy'],
            ['name' => 'Security Levy',           'code' => 'SECURITY',      'description' => 'School security and safety levy'],
            ['name' => 'Building Fund',           'code' => 'BUILDING',      'description' => 'New building / classroom construction fund'],
            ['name' => 'Maintenance Levy',        'code' => 'MAINTENANCE',   'description' => 'General school facility maintenance levy'],

            // ── Facilities & services ──────────────────────────────────────────
            ['name' => 'ICT Fee',                 'code' => 'ICT',           'description' => 'Information and communications technology levy'],
            ['name' => 'Library Fee',             'code' => 'LIBRARY',       'description' => 'Library access and textbook fund'],
            ['name' => 'Laboratory Fee',          'code' => 'LAB',           'description' => 'Science and computer laboratory usage fee'],
            ['name' => 'Sports Fee',              'code' => 'SPORTS',        'description' => 'Sports and physical education charges'],
            ['name' => 'School Bus Fee',          'code' => 'BUS',           'description' => 'Transportation and school bus charges'],
            ['name' => 'Feeding / Cafeteria Fee', 'code' => 'FEEDING',       'description' => 'School canteen and cafeteria charges'],
            ['name' => 'Medical Fee',             'code' => 'MEDICAL',       'description' => 'School health and medical services'],

            // ── Materials & activities ─────────────────────────────────────────
            ['name' => 'Uniform Fee',             'code' => 'UNIFORM',       'description' => 'School uniform and materials'],
            ['name' => 'Textbook / Materials Fee','code' => 'TEXTBOOK',      'description' => 'Textbooks, exercise books and classroom materials'],
            ['name' => 'Stationery Fee',          'code' => 'STATIONERY',    'description' => 'Pens, rulers, and other stationery items'],
            ['name' => 'Homework Diary Fee',      'code' => 'DIARY',         'description' => 'School diary / homework notebook'],
            ['name' => 'Excursion Fee',           'code' => 'EXCURSION',     'description' => 'Field trips and educational excursions'],
            ['name' => 'Cultural Day Fee',        'code' => 'CULTURAL',      'description' => 'Cultural events and celebrations'],
            ['name' => 'Graduation / Valedictory','code' => 'GRADUATION',    'description' => 'Graduation ceremony and valedictory service'],
            ['name' => 'Photo / ID Card Fee',     'code' => 'ID_CARD',       'description' => 'Student ID card and school photo charges'],

            // ── Boarding ───────────────────────────────────────────────────────
            ['name' => 'Boarding Fee',            'code' => 'BOARDING',      'description' => 'Boarding house accommodation and feeding'],
            ['name' => 'Mattress / Bedding Fee',  'code' => 'BEDDING',       'description' => 'Boarding house bedding and mattress provision'],
            ['name' => 'Laundry Fee',             'code' => 'LAUNDRY',       'description' => 'Boarding house laundry services'],

            // ── Miscellaneous ──────────────────────────────────────────────────
            ['name' => 'Late Payment Penalty',    'code' => 'LATE_FEE',      'description' => 'Penalty charge for late fee payment'],
            ['name' => 'Breakage Levy',           'code' => 'BREAKAGE',      'description' => 'Charge for damaged or broken school property'],
            ['name' => 'Portal / Online Fee',     'code' => 'PORTAL',        'description' => 'Online portal access and e-learning platform fee'],
            ['name' => 'Sanitation Fee',          'code' => 'SANITATION',    'description' => 'School environment hygiene and cleaning levy'],
            ['name' => 'School Magazine Fee',     'code' => 'MAGAZINE',      'description' => 'Annual school magazine and newsletter publication'],
            ['name' => 'Leaving Certificate Fee', 'code' => 'LEAVING_CERT',  'description' => 'School leaving / transfer certificate processing fee'],
        ];

        foreach ($feeTypes as $type) {
            FeeType::firstOrCreate(
                ['code' => $type['code'], 'is_system' => true],
                [
                    'name'        => $type['name'],
                    'description' => $type['description'],
                    'is_system'   => true,
                    'is_active'   => true,
                    'school_id'   => null,
                ]
            );
        }
    }
}
