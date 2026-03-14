<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class EnsureBackendAuthenticated
{
    public function handle(Request $request, Closure $next): Response|RedirectResponse
    {
        if (! $request->session()->has('boxipago.token')) {
            return redirect()->route('login');
        }

        if ($this->tokenHasExpired($request)) {
            $this->clearBackendSession($request);

            return redirect()
                ->route('login')
                ->withErrors([
                    'tcCorreo' => 'La sesion ha expirado. Vuelve a iniciar sesion.',
                ]);
        }

        return $next($request);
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
}
