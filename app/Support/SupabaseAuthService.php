<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class SupabaseAuthService
{
    public function isConfigured(): bool
    {
        return filled(config('services.supabase.url')) && filled(config('services.supabase.anon_key'));
    }

    public function authorizationUrl(string $redirectTo, string $codeChallenge): string
    {
        $query = http_build_query([
            'provider' => 'google',
            'redirect_to' => $redirectTo,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 's256',
            'prompt' => 'select_account',
        ]);

        return $this->baseUrl().'/auth/v1/authorize?'.$query;
    }

    public function newCodeVerifier(): string
    {
        return Str::random(64);
    }

    public function codeChallenge(string $codeVerifier): string
    {
        $digest = hash('sha256', $codeVerifier, true);

        return rtrim(strtr(base64_encode($digest), '+/', '-_'), '=');
    }

    /**
     * @return array{access_token?: string, refresh_token?: string, user?: array<string, mixed>}
     *
     * @throws Throwable
     */
    public function exchangeCode(string $authCode, string $codeVerifier): array
    {
        $response = Http::baseUrl($this->baseUrl())
            ->withHeaders([
                'apikey' => (string) config('services.supabase.anon_key'),
            ])
            ->acceptJson()
            ->timeout(15)
            ->post('/auth/v1/token?grant_type=pkce', [
                'auth_code' => $authCode,
                'code_verifier' => $codeVerifier,
            ]);

        $response->throw();

        return (array) $response->json();
    }

    /**
     * @return array<string, mixed>
     *
     * @throws Throwable
     */
    public function userFromAccessToken(string $accessToken): array
    {
        $response = Http::baseUrl($this->baseUrl())
            ->withHeaders([
                'apikey' => (string) config('services.supabase.anon_key'),
                'Authorization' => 'Bearer '.$accessToken,
            ])
            ->acceptJson()
            ->timeout(15)
            ->get('/auth/v1/user');

        $response->throw();

        return (array) $response->json();
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('services.supabase.url'), '/');
    }
}
