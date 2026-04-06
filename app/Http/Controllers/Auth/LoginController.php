<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if ($request->session()->has('boxipago.token')) {
            if ($this->tokenHasExpired($request)) {
                $this->clearBackendSession($request);
            } else {
                return redirect()->route('erp.section', 'tablero');
            }
        }

        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        if (! (bool) config('services.boxipago.endpoints.login', true)) {
            return back()->withErrors([
                'tcCorreo' => 'El acceso por API de login esta deshabilitado por configuracion.',
            ]);
        }

        if (! filled((string) config('services.boxipago.login_url'))) {
            return back()->withErrors([
                'tcCorreo' => 'No se configuro la URL de login del backend.',
            ]);
        }
        $credentials = $request->validate([
            'tcCorreo' => ['required', 'email'],
            'tcPassword' => ['required', 'string'],
        ], [
            'tcCorreo.required' => 'El correo es obligatorio.',
            'tcCorreo.email' => 'Ingresa un correo valido.',
            'tcPassword.required' => 'La contrasena es obligatoria.',
        ]);

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->timeout(config('services.boxipago.timeout'))
                ->post(config('services.boxipago.login_url'), $credentials);
        } catch (ConnectionException $exception) {
            return back()
                ->withInput($request->except('tcPassword'))
                ->withErrors([
                    'tcCorreo' => str_contains(strtolower($exception->getMessage()), 'curl error 28')
                        ? 'El login del backend esta tardando demasiado (timeout).'
                        : 'Error de conexion',
                ]);
        }

        if (! $response->successful()) {
            return back()
                ->withInput($request->except('tcPassword'))
                ->withErrors([
                    'tcCorreo' => 'Las credenciales no son correctas.',
                ]);
        }

        $payload = $response->json();
        $payload = is_array($payload) ? $payload : [];
        $token = $this->extractToken(
            $payload,
            $response->body(),
            [
                $response->header('Authorization'),
                $response->header('authorization'),
            ],
        );

        if (! filled($token)) {
            Log::warning('BOXIPAGO login sin token interpretable', [
                'status' => $response->status(),
                'json' => $payload,
                'body' => $response->body(),
                'authorization_header' => $response->header('Authorization'),
            ]);

            return back()
                ->withInput($request->except('tcPassword'))
                ->withErrors([
                    'tcCorreo' => 'El backend respondio, pero el token vino con un formato no reconocido. Revise storage/logs/laravel.log.',
                ]);
        }

        $request->session()->put('boxipago', [
            'token' => $token,
            'token_type' => $this->extractTokenType($payload, [
                $response->header('Authorization'),
                $response->header('authorization'),
            ]),
            'expires_at' => $this->resolveExpiresAt($payload),
            'email' => $credentials['tcCorreo'],
            'payload' => $payload,
        ]);
        $request->session()->regenerate();

        return redirect()->intended(route('erp.section', 'tablero'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->clearBackendSession($request);

        return redirect()->route('login');
    }

    private function tokenHasExpired(Request $request): bool
    {
        $expiresAt = data_get($request->session()->get('boxipago', []), 'expires_at');

        if (! is_string($expiresAt) || trim($expiresAt) === '') {
            return false;
        }

        try {
            return Carbon::now()->greaterThanOrEqualTo(Carbon::parse($expiresAt));
        } catch (\Throwable) {
            return false;
        }
    }

    private function clearBackendSession(Request $request): void
    {
        $request->session()->forget('boxipago');
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    private function extractToken(array $payload, string $rawBody = '', array $headerCandidates = []): ?string
    {
        $candidates = [
            data_get($payload, 'tcTokenAccess'),
            data_get($payload, 'token'),
            data_get($payload, 'access_token'),
            data_get($payload, 'accessToken'),
            data_get($payload, 'bearer_token'),
            data_get($payload, 'plainTextToken'),
            data_get($payload, 'plain_text_token'),
            data_get($payload, 'data.tcTokenAccess'),
            data_get($payload, 'data.token'),
            data_get($payload, 'data.access_token'),
            data_get($payload, 'data.accessToken'),
            data_get($payload, 'data.bearer_token'),
            data_get($payload, 'data.plainTextToken'),
            data_get($payload, 'data.plain_text_token'),
            data_get($payload, 'values.tcTokenAccess'),
            data_get($payload, 'values.token'),
            data_get($payload, 'values.access_token'),
            data_get($payload, 'values.accessToken'),
            data_get($payload, 'values.bearer_token'),
            data_get($payload, 'values.plainTextToken'),
            data_get($payload, 'values.plain_text_token'),
            data_get($payload, 'authorization.token'),
            data_get($payload, 'authorisation.token'),
            data_get($payload, 'authorization'),
            data_get($payload, 'authorisation'),
            data_get($payload, 'original.tcTokenAccess'),
            data_get($payload, 'original.token'),
            data_get($payload, 'original.access_token'),
            data_get($payload, 'original.accessToken'),
            data_get($payload, 'original.plainTextToken'),
            data_get($payload, 'original.plain_text_token'),
            ...$headerCandidates,
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && trim($candidate) !== '') {
                return $this->normalizeToken(trim($candidate));
            }
        }

        if ($rawBody !== '') {
            $decoded = json_decode($rawBody, true);

            if (is_array($decoded)) {
                return $this->extractToken($decoded, '', $headerCandidates);
            }
        }

        return null;
    }

    private function extractTokenType(array $payload, array $headerCandidates = []): string
    {
        $type = data_get($payload, 'tcTokenType')
            ?? data_get($payload, 'token_type')
            ?? data_get($payload, 'tokenType')
            ?? data_get($payload, 'data.tcTokenType')
            ?? data_get($payload, 'data.token_type')
            ?? data_get($payload, 'data.tokenType')
            ?? data_get($payload, 'values.tcTokenType')
            ?? data_get($payload, 'values.token_type')
            ?? data_get($payload, 'values.tokenType');

        if (is_string($type) && trim($type) !== '') {
            return trim($type);
        }

        foreach ($headerCandidates as $headerCandidate) {
            if (is_string($headerCandidate) && str_starts_with(strtolower($headerCandidate), 'bearer ')) {
                return 'Bearer';
            }
        }

        return 'Bearer';
    }

    private function normalizeToken(string $token): string
    {
        if (str_starts_with(strtolower($token), 'bearer ')) {
            return trim(substr($token, 7));
        }

        return $token;
    }

    private function resolveExpiresAt(array $payload): ?string
    {
        $expiresAt = data_get($payload, 'ltExpiraToken')
            ?? data_get($payload, 'expires_at')
            ?? data_get($payload, 'expiresAt')
            ?? data_get($payload, 'values.ltExpiraToken')
            ?? data_get($payload, 'values.expires_at')
            ?? data_get($payload, 'values.expiresAt');

        if (is_string($expiresAt) && trim($expiresAt) !== '') {
            return trim($expiresAt);
        }

        $expiresInMinutes = data_get($payload, 'expiresInMinutes')
            ?? data_get($payload, 'expires_in_minutes')
            ?? data_get($payload, 'values.expiresInMinutes')
            ?? data_get($payload, 'values.expires_in_minutes');

        if (is_numeric($expiresInMinutes)) {
            $minutes = (int) $expiresInMinutes;

            if ($minutes > 0) {
                return Carbon::now()->addMinutes($minutes)->toDateTimeString();
            }
        }

        return null;
    }
}

