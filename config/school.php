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

    'name' => env('SCHOOL_NAME', 'Default School Name'),
    'address' => env('SCHOOL_ADDRESS', '123 School St, Education City'),
    'contact_email' => env('SCHOOL_CONTACT_EMAIL', 'contact@school.com'),
    'contact_phone' => env('SCHOOL_CONTACT_PHONE', '+1234567890'),
    'timezone' => env('SCHOOL_TIMEZONE', 'UTC'),
    'locale' => env('SCHOOL_LOCALE', 'en'),
    'currency' => env('SCHOOL_CURRENCY', 'USD'),
    'logo' => env('SCHOOL_LOGO', 'default-logo.png'),
    'favicon' => env('SCHOOL_FAVICON', 'favicon.ico'),
    'theme' => env('SCHOOL_THEME', 'default'),
    'maintenance_mode' => env('SCHOOL_MAINTENANCE_MODE', false),
    'maintenance_message' => env('SCHOOL_MAINTENANCE_MESSAGE', 'The school is currently under maintenance. Please check back later.'),
    'features' => [
        'student_portal' => env('SCHOOL_FEATURE_STUDENT_PORTAL', true),
        'teacher_portal' => env('SCHOOL_FEATURE_TEACHER_PORTAL', true),
        'parent_portal' => env('SCHOOL_FEATURE_PARENT_PORTAL', true),
        'online_classes' => env('SCHOOL_FEATURE_ONLINE_CLASSES', true),
        'attendance_tracking' => env('SCHOOL_FEATURE_ATTENDANCE_TRACKING', true),
        'grading_system' => env('SCHOOL_FEATURE_GRADING_SYSTEM', true),
    ],
    'social_media_links' => [
        'facebook' => env('SCHOOL_FACEBOOK_LINK', 'https://facebook.com/school'),
        'twitter' => env('SCHOOL_TWITTER_LINK', 'https://twitter.com/school'),
        'instagram' => env('SCHOOL_INSTAGRAM_LINK', 'https://instagram.com/school'),
        'linkedin' => env('SCHOOL_LINKEDIN_LINK', 'https://linkedin.com/school'),
    ],
    'default_role' => env('SCHOOL_DEFAULT_ROLE', 'student'), // Default role for new users
    'default_language' => env('SCHOOL_DEFAULT_LANGUAGE', 'en'), // Default language for the school
    'default_theme' => env('SCHOOL_DEFAULT_THEME', 'light'), // Default theme
    'default_currency' => env('SCHOOL_DEFAULT_CURRENCY', 'USD'), // Default currency for transactions
    'max_students_per_class' => env('SCHOOL_MAX_STUDENTS_PER_CLASS', 30), // Maximum number of students allowed in a class
    'enable_notifications' => env('SCHOOL_ENABLE_NOTIFICATIONS', true), // Enable or disable notifications
    'notification_email' => env('SCHOOL_NOTIFICATION_EMAIL', 'notifications@school.com'),
    'data' => [],
];
