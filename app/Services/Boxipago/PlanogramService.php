<?php

namespace App\Services\Boxipago;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class PlanogramService
{

    public function storePlanogramCells(array $sessionData, int $planogramId, array $payload): array
    {
        if (! $this->isPlanogramsEndpointEnabled()) {
            return $this->disabledPlanogramActionResult('Modulo de planograma en migracion. Endpoint legacy deshabilitado temporalmente.');
        }

        if (! filled((string) config('services.boxipago.planogram_index_url'))) {
            return $this->disabledPlanogramActionResult('No se configuro la URL base de planograma del backend.');
        }
        $token = data_get($sessionData, 'token');
        $tokenType = data_get($sessionData, 'token_type', 'Bearer');

        if (! filled($token)) {
            return [
                'success' => false,
                'message' => 'No hay un token activo para guardar las celdas del planograma.',
            ];
        }

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withToken($token, filled($tokenType) ? $tokenType : 'Bearer')
                ->timeout(config('services.boxipago.timeout'))
                ->post(rtrim((string) config('services.boxipago.planogram_index_url'), '/').'/'.$planogramId.'/celdas', $payload);
        } catch (ConnectionException) {
            return [
                'success' => false,
                'message' => 'No se pudo conectar con la API de celdas del planograma de BOXIPAGO.',
            ];
        }

        if (! $response->successful()) {
            if ($this->isUnauthorized($response)) {
                return [
                    'success' => false,
                    'message' => 'La sesion expiro. Vuelve a iniciar sesion.',
                    'unauthorized' => true,
                ];
            }

            return [
                'success' => false,
                'message' => $this->extractResponseMessage(
                    $response,
                    'El backend no pudo guardar las celdas del planograma.',
                ),
                'unauthorized' => false,
            ];
        }

        return [
            'success' => true,
            'message' => $this->extractResponseMessage(
                $response,
                'Celdas del planograma guardadas correctamente.',
            ),
            'unauthorized' => false,
        ];
    }


    public function assignProductsToCells(array $sessionData, int $planogramId, array $cells): array
    {
        if (! $this->isPlanogramsEndpointEnabled()) {
            return $this->disabledPlanogramActionResult('Modulo de planograma en migracion. Endpoint legacy deshabilitado temporalmente.');
        }

        if (! filled((string) config('services.boxipago.planogram_index_url'))) {
            return $this->disabledPlanogramActionResult('No se configuro la URL base de planograma del backend.');
        }
        $token = data_get($sessionData, 'token');
        $tokenType = data_get($sessionData, 'token_type', 'Bearer');

        if (! filled($token)) {
            return [
                'success' => false,
                'message' => 'No hay un token activo para asignar productos en el planograma.',
            ];
        }

        $errors = [];

        foreach ($cells as $cell) {
            $cellId = (int) data_get($cell, 'tnPlanogramaCelda', 0);
            $productId = (int) data_get($cell, 'tnProducto', 0);
            $quantity = max((int) data_get($cell, 'tnCantidad', 0), 0);

            if ($cellId <= 0 || $productId <= 0) {
                continue;
            }

            try {
                $response = Http::acceptJson()
                    ->asJson()
                    ->withToken($token, filled($tokenType) ? $tokenType : 'Bearer')
                    ->timeout(config('services.boxipago.timeout'))
                    ->post(
                        rtrim((string) config('services.boxipago.planogram_index_url'), '/').'/'.$planogramId.'/celda/'.$cellId.'/asignar-producto',
                        [
                            'tnProducto' => $productId,
                            'tnCantidad' => $quantity,
                        ]
                    );
            } catch (ConnectionException) {
                $errors[] = 'No se pudo conectar con la API al asignar la celda '.$cellId.'.';
                continue;
            }

            if (! $response->successful()) {
                if ($this->isUnauthorized($response)) {
                    return [
                        'success' => false,
                        'message' => 'La sesion expiro. Vuelve a iniciar sesion.',
                        'unauthorized' => true,
                    ];
                }

                $errors[] = $this->extractResponseMessage(
                    $response,
                    'El backend no pudo asignar el producto en la celda '.$cellId.'.',
                );
            }
        }

        if ($errors !== []) {
            return [
                'success' => false,
                'message' => implode(' | ', array_unique($errors)),
                'unauthorized' => false,
            ];
        }

        return [
            'success' => true,
            'message' => 'Productos asignados al planograma correctamente.',
            'unauthorized' => false,
        ];
    }

    public function activatePlanogram(array $sessionData, int $planogramId): array
    {
        if (! $this->isPlanogramsEndpointEnabled()) {
            return $this->disabledPlanogramActionResult('Modulo de planograma en migracion. Endpoint legacy deshabilitado temporalmente.');
        }

        if (! filled((string) config('services.boxipago.planogram_index_url'))) {
            return $this->disabledPlanogramActionResult('No se configuro la URL base de planograma del backend.');
        }
        $token = data_get($sessionData, 'token');
        $tokenType = data_get($sessionData, 'token_type', 'Bearer');

        if (! filled($token)) {
            return [
                'success' => false,
                'message' => 'No hay un token activo para activar el planograma.',
            ];
        }

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withToken($token, filled($tokenType) ? $tokenType : 'Bearer')
                ->timeout(config('services.boxipago.timeout'))
                ->put(rtrim((string) config('services.boxipago.planogram_index_url'), '/').'/'.$planogramId.'/activar');
        } catch (ConnectionException) {
            return [
                'success' => false,
                'message' => 'No se pudo conectar con la API para activar el planograma.',
            ];
        }

        if (! $response->successful()) {
            if ($this->isUnauthorized($response)) {
                return [
                    'success' => false,
                    'message' => 'La sesion expiro. Vuelve a iniciar sesion.',
                    'unauthorized' => true,
                ];
            }

            return [
                'success' => false,
                'message' => $this->extractResponseMessage(
                    $response,
                    'El backend no pudo activar el planograma.',
                ),
                'unauthorized' => false,
            ];
        }

        return [
            'success' => true,
            'message' => $this->extractResponseMessage(
                $response,
                'Planograma activado correctamente.',
            ),
            'unauthorized' => false,
        ];
    }
    public function createPlanogram(array $sessionData, array $payload): array
    {
        if (! $this->isPlanogramsEndpointEnabled()) {
            return $this->disabledPlanogramActionResult('Modulo de planograma en migracion. Endpoint legacy deshabilitado temporalmente.');
        }

        if (! filled((string) config('services.boxipago.planogram_store_url'))) {
            return $this->disabledPlanogramActionResult('No se configuro la URL de creacion de planograma del backend.');
        }
        $token = data_get($sessionData, 'token');
        $tokenType = data_get($sessionData, 'token_type', 'Bearer');

        if (! filled($token)) {
            return [
                'success' => false,
                'message' => 'No hay un token activo para registrar el planograma.',
            ];
        }

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withToken($token, filled($tokenType) ? $tokenType : 'Bearer')
                ->timeout(config('services.boxipago.timeout'))
                ->post(config('services.boxipago.planogram_store_url'), $payload);
        } catch (ConnectionException) {
            return [
                'success' => false,
                'message' => 'No se pudo conectar con la API de planogramas de BOXIPAGO.',
            ];
        }

        if (! $response->successful()) {
            if ($this->isUnauthorized($response)) {
                return [
                    'success' => false,
                    'message' => 'La sesion expiro. Vuelve a iniciar sesion.',
                    'unauthorized' => true,
                ];
            }

            return [
                'success' => false,
                'message' => $this->extractResponseMessage(
                    $response,
                    'El backend no pudo registrar el planograma.',
                ),
                'unauthorized' => false,
            ];
        }

        return [
            'success' => true,
            'message' => $this->extractResponseMessage(
                $response,
                'Planograma enviado correctamente al backend.',
            ),
            'unauthorized' => false,
        ];
    }

    private function isUnauthorized(Response $response): bool
    {
        return in_array($response->status(), [401, 403], true);
    }

    private function extractResponseMessage(Response $response, string $fallback): string
    {
        $payload = $response->json();
        $payload = is_array($payload) ? $payload : [];

        foreach ([
            data_get($payload, 'tcMensaje'),
            data_get($payload, 'message'),
            data_get($payload, 'mensaje'),
            data_get($payload, 'data.tcMensaje'),
            data_get($payload, 'data.message'),
            data_get($payload, 'error'),
        ] as $candidate) {
            if (is_string($candidate) && trim($candidate) !== '') {
                return trim($candidate);
            }
        }

        return $fallback;
    }
    private function isPlanogramsEndpointEnabled(): bool
    {
        return (bool) config('services.boxipago.endpoints.planograms', false);
    }
    private function disabledPlanogramActionResult(string $message): array
    {
        return [
            'success' => false,
            'message' => $message,
            'unauthorized' => false,
        ];
    }
}



