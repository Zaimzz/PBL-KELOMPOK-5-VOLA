<?php

namespace App\Http\Middleware;

use App\Models\IdempotencyKey;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureIdempotency
{
    /**
     * Lindungi endpoint POST kritis agar aman diulang (idempotent) menggunakan header Idempotency-Key.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $key = trim((string) $request->header('Idempotency-Key', ''));

        if ($key === '') {
            return response()->json([
                'message' => 'Header Idempotency-Key wajib diisi.',
            ], 400);
        }

        if (strlen($key) > 64) {
            return response()->json([
                'message' => 'Header Idempotency-Key maksimal 64 karakter.',
            ], 400);
        }

        $userId = $request->user()->id;
        $hash = hash('sha256', $request->getContent());

        try {
            $record = IdempotencyKey::create([
                'user_id' => $userId,
                'key' => $key,
                'request_hash' => $hash,
            ]);
        } catch (UniqueConstraintViolationException) {
            $record = IdempotencyKey::where('user_id', $userId)
                ->where('key', $key)
                ->firstOrFail();

            if ($record->request_hash !== $hash) {
                return response()->json([
                    'message' => 'Idempotency-Key sudah dipakai untuk payload request lain.',
                ], 422);
            }

            if ($record->response_status === null) {
                return response()->json([
                    'message' => 'Request dengan key ini masih diproses. Silakan coba lagi sesaat.',
                ], 409);
            }

            return response($record->response_body, $record->response_status)
                ->header('Content-Type', 'application/json')
                ->header('Idempotent-Replayed', 'true');
        }

        try {
            $response = $next($request);
        } catch (\Throwable $e) {
            $record->delete();
            throw $e;
        }

        if ($response->isSuccessful()) {
            $record->update([
                'response_status' => $response->getStatusCode(),
                'response_body' => $response->getContent(),
            ]);
        } else {
            // Gagal (mis. 422/403/500): bebaskan key agar klien bisa memperbaiki dan mencoba ulang
            $record->delete();
        }

        return $response;
    }
}
