<?php

namespace App\Providers;

use App\Models\UserLog;
use App\Support\ResilientFilesystem;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton('files', static fn () => new ResilientFilesystem);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(Login::class, function (Login $event): void {
            $this->logAuthEvent(
                userId: $event->user->id ?? null,
                action: 'user_login',
                message: "User {$event->user->email} logged in.",
            );
        });

        Event::listen(Logout::class, function (Logout $event): void {
            if (! $event->user) {
                return;
            }

            $this->logAuthEvent(
                userId: $event->user->id,
                action: 'user_logout',
                message: "User {$event->user->email} logged out.",
            );
        });

        Event::listen(Failed::class, function (Failed $event): void {
            $email = (string) ($event->credentials['email'] ?? 'unknown');

            $this->logAuthEvent(
                userId: $event->user?->id,
                action: 'login_failed',
                message: "Failed login attempt for {$email}.",
            );
        });
    }

    protected function logAuthEvent(?int $userId, string $action, string $message): void
    {
        try {
            if (! Schema::hasTable('user_logs')) {
                return;
            }

            UserLog::query()->create([
                'user_id' => $userId,
                'action' => $action,
                'entity_type' => 'user',
                'entity_id' => $userId,
                'message' => $message,
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
            ]);
        } catch (Throwable) {
            // Ignore logging errors to avoid breaking auth flows.
        }
    }
}
