<?php

namespace Database\Seeders;

use App\Modules\School\SubjectManagement\Models\Subject;
use Illuminate\Database\Seeder;

class SubjectSeeder extends Seeder
{
    /**
     * Seed the Nigerian school curriculum subject catalog (NERDC).
     * These are system-wide subjects visible to all schools.
     * Schools may still create their own custom subjects.
     */
    public function run(): void
    {
        $subjects = [
            // ── Core subjects (all levels) ─────────────────────────────────────
            ['name' => 'English Language',         'code' => 'ENG',  'type' => 'core'],
            ['name' => 'Mathematics',               'code' => 'MTH',  'type' => 'core'],
            ['name' => 'Basic Science',             'code' => 'BSC',  'type' => 'core'],
            ['name' => 'Social Studies',            'code' => 'SST',  'type' => 'core'],
            ['name' => 'Cultural & Creative Arts',  'code' => 'CCA',  'type' => 'core'],
            ['name' => 'Physical & Health Education', 'code' => 'PHE', 'type' => 'core'],
            ['name' => 'Verbal Reasoning',          'code' => 'VRB',  'type' => 'core'],
            ['name' => 'Quantitative Reasoning',    'code' => 'QNT',  'type' => 'core'],
            ['name' => 'Civic Education',           'code' => 'CVE',  'type' => 'core'],
            ['name' => 'Agricultural Science',      'code' => 'AGR',  'type' => 'core'],
            ['name' => 'Computer Studies',          'code' => 'CMP',  'type' => 'core'],
            ['name' => 'Basic Technology',          'code' => 'BTH',  'type' => 'core'],
            ['name' => 'Business Studies',          'code' => 'BUS',  'type' => 'core'],

            // ── Core subjects (Senior Secondary) ───────────────────────────────
            ['name' => 'Biology',                   'code' => 'BIO',  'type' => 'core'],
            ['name' => 'Physics',                   'code' => 'PHY',  'type' => 'core'],
            ['name' => 'Chemistry',                 'code' => 'CHM',  'type' => 'core'],
            ['name' => 'Economics',                 'code' => 'ECO',  'type' => 'core'],
            ['name' => 'Government',                'code' => 'GOV',  'type' => 'core'],
            ['name' => 'Geography',                 'code' => 'GEO',  'type' => 'core'],
            ['name' => 'Literature in English',     'code' => 'LIT',  'type' => 'core'],

            // ── Elective subjects ──────────────────────────────────────────────
            ['name' => 'Further Mathematics',       'code' => 'FMT',  'type' => 'elective'],
            ['name' => 'Financial Accounting',      'code' => 'FAC',  'type' => 'elective'],
            ['name' => 'Commerce',                  'code' => 'COM',  'type' => 'elective'],
            ['name' => 'Marketing',                 'code' => 'MKT',  'type' => 'elective'],
            ['name' => 'Office Practice',           'code' => 'OFP',  'type' => 'elective'],
            ['name' => 'Technical Drawing',         'code' => 'TDR',  'type' => 'elective'],
            ['name' => 'Foods & Nutrition',         'code' => 'FDN',  'type' => 'elective'],
            ['name' => 'Home Economics',            'code' => 'HEC',  'type' => 'elective'],
            ['name' => 'Visual Arts',               'code' => 'VAR',  'type' => 'elective'],
            ['name' => 'Data Processing',           'code' => 'DTP',  'type' => 'elective'],
            ['name' => 'Music',                     'code' => 'MUS',  'type' => 'elective'],
            ['name' => 'Christian Religious Studies', 'code' => 'CRS', 'type' => 'elective'],
            ['name' => 'Islamic Studies',           'code' => 'ISL',  'type' => 'elective'],
            ['name' => 'Religious & National Values', 'code' => 'RNV', 'type' => 'elective'],
            ['name' => 'Yoruba Language',           'code' => 'YOR',  'type' => 'elective'],
            ['name' => 'Igbo Language',             'code' => 'IGB',  'type' => 'elective'],
            ['name' => 'Hausa Language',            'code' => 'HAU',  'type' => 'elective'],
            ['name' => 'French Language',           'code' => 'FRE',  'type' => 'elective'],

            // ── Optional subjects ──────────────────────────────────────────────
            ['name' => 'Pre-Vocational Studies',    'code' => 'PVS',  'type' => 'optional'],
        ];

        foreach ($subjects as $data) {
            Subject::withoutGlobalScopes()->firstOrCreate(
                ['code' => $data['code'], 'is_system' => true],
                array_merge($data, [
                    'school_id' => null,
                    'is_system' => true,
                    'is_active' => true,
                    'status'    => 'active',
                ]),
            );
        }
    }
}

