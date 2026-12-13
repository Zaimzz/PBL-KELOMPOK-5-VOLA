<?php

namespace App\Support;

use App\Enums\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class IntendedRedirect
{
    public static function to(Request $request, UserRole $role, string $fallback): RedirectResponse
    {
        $intended = $request->session()->pull('url.intended');

        if (! is_string($intended) || trim($intended) === '') {
            return redirect($fallback);
        }

        if (! self::isAllowedForRole($intended, $role, $request)) {
            return redirect($fallback);
        }

        return redirect()->to($intended);
    }

    public static function isAllowedForRole(string $url, UserRole $role, Request $request): bool
    {
        $host = parse_url($url, PHP_URL_HOST);
        if (is_string($host) && $host !== '' && strcasecmp($host, $request->getHost()) !== 0) {
            return false;
        }

        $rawPath = parse_url($url, PHP_URL_PATH);
        $path = '/'.ltrim((string) $rawPath, '/');

        if (in_array($path, ['/login', '/logout', '/register', '/admin/login', '/admin/logout', '/eo/logout'], true)) {
            return false;
        }

        $isAdminPath = $path === '/admin' || str_starts_with($path, '/admin/');
        $isEoPath = $path === '/eo' || str_starts_with($path, '/eo/');

        return match ($role) {
            UserRole::Admin => $isAdminPath,
            UserRole::Eo => $isEoPath,
            UserRole::Volunteer => ! $isAdminPath && ! $isEoPath,
        };
    }
}
