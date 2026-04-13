<?php

use App\Support\PermissionRegistry;

return [

    /*
    |--------------------------------------------------------------------------
    | Passport Guard
    |--------------------------------------------------------------------------
    |
    | Here you may specify which authentication guard Passport will use when
    | authenticating users. This value should correspond with one of your
    | guards that is already present in your "auth" configuration file.
    |
    */

    'guard' => 'web',

    /*
    |--------------------------------------------------------------------------
    | Encryption Keys
    |--------------------------------------------------------------------------
    |
    | Passport uses encryption keys while generating secure access tokens for
    | your application. By default, the keys are stored as local files but
    | can be set via environment variables when that is more convenient.
    |
    */

    'private_key' => env('PASSPORT_PRIVATE_KEY'),

    'public_key' => env('PASSPORT_PUBLIC_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Passport Database Connection
    |--------------------------------------------------------------------------
    |
    | By default, Passport's models will utilize your application's default
    | database connection. If you wish to use a different connection you
    | may specify the configured name of the database connection here.
    |
    */

    'connection' => env('PASSPORT_CONNECTION'),

    /*
    |-------------------------------------------------------------------------
    | Passport Authorization Code Endpoint
    |------------------------------------------------------------------------
    | This endpoint will authorize the client's authorization code and grant the
    | client
    */

    'authorization_endpoint' => env('PASSPORT_AUTHORIZATION_ENDPOINT'),

    /*
    |-------------------------------------------------------------------------
    | Passport Token Endpoint
    |------------------------------------------------------------------------
    |
    |
    */

    'token_endpoint' => env('PASSPORT_TOKEN_ENDPOINT'),

    /*
    |-------------------------------------------------------------------------
    | Passport Device Code Endpoint
    |------------------------------------------------------------------------
    |
    |
    */

    'device_code_endpoint' => env('PASSPORT_DEVICE_CODE_ENDPOINT'),

    /*
    |--------------------------------------------------------------------------
    | Cookie Name
    |--------------------------------------------------------------------------
    |
    */

    'cookie_name' => env('PASSPORT_COOKIE_NAME', 'laravel_token'),

    /*
    |--------------------------------------------------------------------------
    | Default Scope
    |--------------------------------------------------------------------------
    |
    */

    'default_scopes' => [
        'users.view',
    ],

    /*
    |--------------------------------------------------------------------------
    | Token Scope
    |--------------------------------------------------------------------------
    |
    */

    'scopes' => PermissionRegistry::toArray(),

    /*
    |--------------------------------------------------------------------------
    | Client Credential Client
    |--------------------------------------------------------------------------
    |
    */

    'client_credential_client' => [
        'id' => env('PASSPORT_CLIENT_CREDENTIALS_CLIENT_ID'),
        'secret' => env('PASSPORT_CLIENT_CREDENTIALS_CLIENT_SECRET'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Device Code Client
    |--------------------------------------------------------------------------
    |
    */

    'device_code_client' => [
        'id' => env('PASSPORT_DEVICE_CODE_CLIENT_ID'),
        'secret' => env('PASSPORT_DEVICE_CODE_CLIENT_SECRET'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Client
    |--------------------------------------------------------------------------
    |
    */

    'password_client' => [
        'id' => env('PASSPORT_PASSWORD_CLIENT_ID'),
        'secret' => env('PASSPORT_PASSWORD_CLIENT_SECRET'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Implicit Client
    |--------------------------------------------------------------------------
    |
    */

    'implicit_client' => [
        'id' => env('PASSPORT_IMPLICIT_CLIENT_ID'),
        'name' => env('PASSPORT_IMPLICIT_CLIENT_NAME'),
        'redirect_uri' => env('PASSPORT_IMPLICIT_CLIENT_REDIRECT_URI'),
    ],

    /*
    |--------------------------------------------------------------------------
    | PKCE Client
    |--------------------------------------------------------------------------
    |
    */

    'pkce_client' => [
        'id' => env('PASSPORT_PKCE_CLIENT_ID'),
        'name' => env('PASSPORT_PKCE_CLIENT_NAME'),
        'redirect_uri' => env('PASSPORT_PKCE_CLIENT_REDIRECT_URI'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Client
    |--------------------------------------------------------------------------
    |
    */

    'client' => [
        'id' => env('PASSPORT_CLIENT_ID'),
        'secret' => env('PASSPORT_CLIENT_SECRET'),
        'name' => env('PASSPORT_CLIENT_NAME'),
        'redirect_uri' => env('PASSPORT_CLIENT_REDIRECT_URI'),
    ],
];
