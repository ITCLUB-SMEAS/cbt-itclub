<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\Student;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(Login::class, function (Login $event): void {
            if ($event->user instanceof User) {
                AuditLog::record('admin.login', $event->user, 'User admin login.', [
                    'guard' => $event->guard,
                    'ip' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                ], $event->user);
            }

            if ($event->user instanceof Student) {
                AuditLog::record('student.login', $event->user, 'Siswa login.', [
                    'guard' => $event->guard,
                    'ip' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                ]);
            }
        });

        Event::listen(Failed::class, function (Failed $event): void {
            $auditable = $event->user instanceof User || $event->user instanceof Student ? $event->user : null;
            $eventName = $event->guard === 'student' ? 'student.login_failed' : 'admin.login_failed';

            AuditLog::record($eventName, $auditable, 'Percobaan login gagal.', [
                'guard' => $event->guard,
                'login' => $event->credentials['email'] ?? $event->credentials['nisn'] ?? null,
                'ip' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ], $event->user instanceof User ? $event->user : null);
        });

        Event::listen(Lockout::class, function (Lockout $event): void {
            AuditLog::record('auth.lockout', null, 'Login terkena rate limit.', [
                'ip' => $event->request->ip(),
                'login' => $event->request->input('email') ?? $event->request->input('nisn'),
            ]);
        });

        Event::listen(Logout::class, function (Logout $event): void {
            if ($event->user instanceof User) {
                AuditLog::record('admin.logout', $event->user, 'User admin logout.', [
                    'guard' => $event->guard,
                    'ip' => request()->ip(),
                ], $event->user);
            }
        });
    }
}
