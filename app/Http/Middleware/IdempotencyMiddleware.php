<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class IdempotencyMiddleware
{
    /**
     * Mencegah double-input di sisi server untuk permintaan mutasi data (PRD BAB 5).
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $next($request);
        }

        $key = $request->header('X-Idempotency-Key') ?: $request->input('_idempotency_key');
        if (! $key) {
            return $next($request);
        }

        $userId = Auth::id();
        $path = $request->path();

        $existing = DB::table('idempotency_keys')
            ->where('key', $key)
            ->where('user_id', $userId)
            ->where('path', $path)
            ->first();

        if ($existing) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Permintaan duplikat terdeteksi dan diabaikan.',
                ], 409);
            }

            $target = $existing->response_redirect ?: url()->previous();

            return redirect($target)->with('info', 'Permintaan sudah diproses sebelumnya (perlindungan anti double-input).');
        }

        try {
            DB::table('idempotency_keys')->insert([
                'key' => $key,
                'user_id' => $userId,
                'method' => $request->method(),
                'path' => $path,
                'response_status' => 200,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (QueryException) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Permintaan sedang diproses.'], 409);
            }

            return back()->with('info', 'Permintaan sedang diproses.');
        }

        $response = $next($request);

        if ($response->getStatusCode() >= 400) {
            DB::table('idempotency_keys')
                ->where('key', $key)
                ->where('user_id', $userId)
                ->where('path', $path)
                ->delete();
        } elseif ($response->isRedirection()) {
            DB::table('idempotency_keys')
                ->where('key', $key)
                ->where('user_id', $userId)
                ->where('path', $path)
                ->update([
                    'response_status' => $response->getStatusCode(),
                    'response_redirect' => $response->headers->get('Location'),
                    'updated_at' => now(),
                ]);
        }

        return $response;
    }
}
