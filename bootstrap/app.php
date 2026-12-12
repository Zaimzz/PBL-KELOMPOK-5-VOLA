<?php

use App\Enums\UserRole;
use App\Http\Middleware\EnsureEoVerified;
use App\Http\Middleware\EnsureIdempotency;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureValidSession;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR |
                Request::HEADER_X_FORWARDED_HOST |
                Request::HEADER_X_FORWARDED_PORT |
                Request::HEADER_X_FORWARDED_PROTO
        );

        $middleware->encryptCookies(except: [
            'vola_session_active',
            'vola_remember',
            'vola_session_active_eo',
            'vola_remember_eo',
            'vola_session_active_admin',
            'vola_remember_admin',
        ]);

        $middleware->validateCsrfTokens(except: [
            'webhooks/midtrans',
        ]);

        $middleware->web(append: [
            EnsureValidSession::class,
        ]);

        $middleware->alias([
            'role' => EnsureRole::class,
            'eo.verified' => EnsureEoVerified::class,
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
            'idempotent' => EnsureIdempotency::class,
        ]);

        // User yang sudah login diarahkan ke dashboard sesuai role/guard aktif
        $middleware->redirectUsersTo(function (Request $request): string {
            if ($request->is('admin', 'admin/*') && Auth::guard('admin')->check()) {
                return route('admin.dashboard');
            }

            if ($request->is('eo', 'eo/*') && Auth::guard('eo')->check()) {
                return route('eo.dashboard');
            }

            $user = $request->user('crew') ?? $request->user('eo') ?? $request->user('admin');

            return match ($user?->role) {
                UserRole::Admin => route('admin.dashboard'),
                UserRole::Eo => route('eo.dashboard'),
                default => route('dashboard'),
            };
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
