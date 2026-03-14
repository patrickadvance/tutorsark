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
    'multiple_academic_sessions' => env('SCHOOL_MULTIPLE_ACADEMIC_SESSIONS', false), // Whether the school runs multiple academic sessions per year
    'enable_notifications' => env('SCHOOL_ENABLE_NOTIFICATIONS', true), // Enable or disable notifications
    'notification_channels' => [ 'email', 'sms', 'push'], // Available notification channels
    'social_media_links' => [
        'facebook'  => env('SCHOOL_FACEBOOK_LINK', null),
        'twitter'   => env('SCHOOL_TWITTER_LINK', null),
        'instagram' => env('SCHOOL_INSTAGRAM_LINK', null),
        'linkedin'  => env('SCHOOL_LINKEDIN_LINK', null),
        'youtube'   => env('SCHOOL_YOUTUBE_LINK', null),
    ],
];
