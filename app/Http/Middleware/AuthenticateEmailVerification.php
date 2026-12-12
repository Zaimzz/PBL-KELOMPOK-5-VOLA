<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateEmailVerification implements AuthenticatesRequests
{
    public function __construct(private Authenticate $authenticate) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $guards = ['crew', 'eo', 'admin'];
        $accountId = (int) ($request->route('id') ?? $request->integer('account'));

        if ($accountId === 0 && $request->session()->has('url.intended')) {
            $intendedPath = parse_url((string) $request->session()->get('url.intended', ''), PHP_URL_PATH) ?? '';
            $intendedGuard = match (true) {
                $intendedPath === '/eo', str_starts_with($intendedPath, '/eo/') => 'eo',
                $intendedPath === '/admin', str_starts_with($intendedPath, '/admin/') => 'admin',
                default => 'crew',
            };
            $accountId = (int) Auth::guard($intendedGuard)->id();
        }

        foreach ($guards as $guard) {
            $user = Auth::guard($guard)->user();

            if ($user && ($accountId > 0 ? (int) $user->getAuthIdentifier() === $accountId : ! $user->hasVerifiedEmail())) {
                $guards = [$guard];

                break;
            }
        }

        return $this->authenticate->handle($request, $next, ...$guards);
    }
}
