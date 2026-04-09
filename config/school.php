<?php

return [
    /*
    |--------------------------------------------------------------------------
    | School Configuration
    |--------------------------------------------------------------------------
    |
    | This file is for storing the configuration for school-specific settings.
    | It allows you to define various parameters that can be used across the
    | application, such as school name, address, and other relevant details.
    |
    */
    'default_theme' => env('SCHOOL_DEFAULT_THEME', 'light'), // Default theme
    'max_students_per_class' => env('SCHOOL_MAX_STUDENTS_PER_CLASS', 30), // Maximum number of students allowed in a class
    'multiple_academic_sessions' => env('SCHOOL_MULTIPLE_ACADEMIC_SESSIONS', false), // Allow multiple academic sessions per year
    'enable_notifications' => env('SCHOOL_ENABLE_NOTIFICATIONS', true), // Enable or disable notifications
    'notification_channels' => [ 'email', 'sms', 'push'], // Available notification channels

    /*
    |--------------------------------------------------------------------------
    | Attendance Settings
    |--------------------------------------------------------------------------
    |
    | working_days: ISO weekday numbers that are school days (Mon=1 … Sun=7).
    | student_start_time / staff_start_time: HH:MM resumption time per group.
    | student_late_threshold_mins / staff_late_threshold_mins: grace period in
    |   minutes; check-ins after start_time + threshold are flagged as LATE.
    |
    */
    'attendance' => [
        'working_days'                => [1, 2, 3, 4, 5],
        'student_start_time'          => '08:00',
        'student_late_threshold_mins' => 15,
        'staff_start_time'            => '08:00',
        'staff_late_threshold_mins'   => 15,
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Score Types
    |--------------------------------------------------------------------------
    |
    | These score types are automatically created whenever a new academic class
    | is set up. Adjust names, codes, max_score, and position as needed.
    | The sum of max_score values must not exceed 100.
    |
    */
    'default_score_types' => [
        [
            'name' => 'First Continuous Assessment', 
            'code' => 'CA1',   
            'max_score' => 15, 
            'position' => 1
        ],
        [
            'name' => 'Second Continuous Assessment', 
            'code' => 'CA2',   
            'max_score' => 15, 
            'position' => 2
        ],
        [
            'name' => 'Practical Assessment', 
            'code' => 'PA',   
            'max_score' => 10, 
            'position' => 3
        ],
        [
            'name' => 'Examination',           
            'code' => 'EXAM', 
            'max_score' => 60, 
            'position' => 4
        ],
    ],

    'social_media_links' => [
        'facebook'  => env('SCHOOL_FACEBOOK_LINK', null),
        'twitter'   => env('SCHOOL_TWITTER_LINK', null),
        'instagram' => env('SCHOOL_INSTAGRAM_LINK', null),
        'linkedin'  => env('SCHOOL_LINKEDIN_LINK', null),
        'youtube'   => env('SCHOOL_YOUTUBE_LINK', null),
    ],
];
