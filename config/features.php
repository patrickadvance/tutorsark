<?php

return [
    'custom-theme' => [
        'description' => 'Enable custom themes for tenants.',
        'default' => false,
        'rollout-date' => '2024-07-15',
    ],

    'weather-settings' => [
        'description' => 'Allow schools to configure weather cities for their dashboard.',
        'default' => true,
    ],

    'authorization-management' => [
        'description' => 'Enable role and permission management module for schools.',
        'default' => true,
    ],
];
