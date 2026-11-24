<?php

use App\Http\Middleware\AfterMiddleware;
use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\AuditAccessDenials;
use App\Http\Middleware\BeforeMiddleware;
use App\Http\Middleware\EnsureDeveloperAccess;
use App\Http\Middleware\EnsureIsPlatformStaff;
use App\Http\Middleware\EnsurePortalIsActive;
use App\Http\Middleware\EnsureProfileIsComplete;
use App\Http\Middleware\EnsureSchoolIsSubscribed;
use App\Http\Middleware\EnsureTokenAbilityForMethod;
use App\Http\Middleware\EnsureUserBelongsToSchool;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\InitializeTenancyForFortify;
use App\Http\Middleware\PreventAccessFromSchoolDomains;
use App\Http\Middleware\SchoolsPermission;
use App\Http\Middleware\SetDefaultLocaleForUrls;
use App\Http\Middleware\SyncSubscriptionStatus;
use App\Http\Middleware\TerminatingMiddleware;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        // web: __DIR__.'/../routes/web.php',
        // api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
        using: function (Application $app) {
            $centralDomain = config('app.domain');
            $staffDomain = config('app.staff_domain');

            if ($centralDomain) {
                Route::prefix('api')
                    ->domain($centralDomain)
                    ->middleware([
                        'api',
                        PreventAccessFromSchoolDomains::class,
                    ])
                    ->group(base_path('routes/api.php'));

                Route::middleware([
                    'web',
                    PreventAccessFromSchoolDomains::class,
                ])
                    ->domain($centralDomain)
                    ->group(base_path('routes/web.php'));
            }

            if ($staffDomain) {
                Route::middleware([
                    'web',
                    PreventAccessFromSchoolDomains::class,
                ])
                    ->name('staff.')
                    ->domain($staffDomain)
                    ->group(base_path('routes/staff/web.php'));
            }
        }
    )
    ->withMiddleware(function (Middleware $middleware): void {
        /**
         * Custom Global Middleware
         */
        $middleware->append(AssignRequestId::class);
        $middleware->append(TerminatingMiddleware::class);

        /**
         * Used for universal routes for multitenancy.
         */
        $middleware->group('universal', []);

        // Encrypt cookies except for the specified ones
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            InitializeTenancyForFortify::class, // Initialize tenancy early for tenant domains
            HandleAppearance::class,
            SchoolsPermission::class, // Set Spatie team ID (school_id) before any role/portal checks
            EnsurePortalIsActive::class, // Resolve active portal before Inertia shares props
            SyncSubscriptionStatus::class,       // Transition subscription statuses in real-time per school domain
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,

            SetDefaultLocaleForUrls::class, // This middleware is used to set the default locale for URLs
        ]);

        // Sanctum: browser requests from the app's own (school) domains authenticate with the
        // session cookie + CSRF token; every other client uses a Bearer personal access token.
        $middleware->statefulApi();

        // The denial auditor must wrap authentication so 401 responses are recorded too.
        $middleware->prependToPriorityList(
            before: AuthenticatesRequests::class,
            prepend: AuditAccessDenials::class,
        );

        $middleware->api(append: [
            SetDefaultLocaleForUrls::class, // This middleware is used to set the default locale for URLs
            SchoolsPermission::class, // This middleware is used to check if the user has permission to access schools
        ]);

        /**
         * The application's middleware aliases.
         */
        $middleware->alias([
            /**
             * Laravel Pennant
             */
            'features' => EnsureFeaturesAreActive::class,
            /**
             * Laravel Sanctum token abilities
             */
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
            'token.ability' => EnsureTokenAbilityForMethod::class,
            'school.member' => EnsureUserBelongsToSchool::class,
            'audit.denials' => AuditAccessDenials::class,
            /**
             * Laravel Permissions
             */
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            /**
             * Custom Middleware
             */
            'after' => AfterMiddleware::class,
            'before' => BeforeMiddleware::class,
            'set_default_locale' => SetDefaultLocaleForUrls::class,
            'developer-access' => EnsureDeveloperAccess::class,
            'profile.complete' => EnsureProfileIsComplete::class,
            'portal' => EnsurePortalIsActive::class,
            'staff.only' => EnsureIsPlatformStaff::class,
            'subscribed' => EnsureSchoolIsSubscribed::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->withEvents(discover: [
        ...(glob(__DIR__.'/../app/Modules/*/*/Listeners', GLOB_ONLYDIR) ?: []),
        ...(glob(__DIR__.'/../app/Modules/*/*/Subscribers', GLOB_ONLYDIR) ?: []),
    ])
    ->withCommands(commands: [
        ...(glob(__DIR__.'/../app/Modules/*/*/Console/Commands', GLOB_ONLYDIR) ?: []),
    ])
    ->create();
