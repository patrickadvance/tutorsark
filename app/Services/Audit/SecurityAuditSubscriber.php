<?php

namespace App\Services\Audit;

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Events\Dispatcher;

/**
 * Authentication events for the audit trail. Registered explicitly (not auto-discovered).
 */
class SecurityAuditSubscriber
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function onLogin(Login $event): void
    {
        $this->auditLogger->record('auth.login', context: ['guard' => $event->guard, 'remember' => $event->remember], userId: $event->user->getAuthIdentifier());
    }

    public function onFailed(Failed $event): void
    {
        $this->auditLogger->record('auth.failed', context: [
            'guard' => $event->guard,
            'email' => $event->credentials['email'] ?? null,
        ], userId: $event->user?->getAuthIdentifier());
    }

    public function onLogout(Logout $event): void
    {
        $this->auditLogger->record('auth.logout', context: ['guard' => $event->guard], userId: $event->user?->getAuthIdentifier());
    }

    public function onPasswordReset(PasswordReset $event): void
    {
        $this->auditLogger->record('auth.password_reset', userId: $event->user->getAuthIdentifier());
    }

    /**
     * @return array<class-string, string>
     */
    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'onLogin',
            Failed::class => 'onFailed',
            Logout::class => 'onLogout',
            PasswordReset::class => 'onPasswordReset',
        ];
    }
}
