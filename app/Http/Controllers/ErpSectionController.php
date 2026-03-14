<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class ErpSectionController extends Controller
{
    private const SECTIONS = [
        'tablero' => 'TABLERO',
        'productos' => 'PRODUCTOS',
        'maquinas' => 'MAQUINAS',
        'planograma' => 'PLANOGRAMA',
        'pedidos' => 'PEDIDOS',
        'usuarios' => 'USUARIOS',
        'alertas' => 'ALERTAS',
    ];

    private const MACHINES_PER_PAGE = 6;

    private const MACHINE_SUMMARY_COLUMNS = [
        'machine_id' => 'ID MAQUINA',
        'machine_name' => 'NOMBRE',
        'machine_status' => 'ESTADO',
        'machine_location_text' => 'UBICACION',
        'machine_last_connection' => 'ULTIMA CONEXION',
    ];

    public function show(Request $request, string $section): View
    {
        abort_unless(array_key_exists($section, self::SECTIONS), 404);

        return view('erp.section', [
            'currentSection' => $section,
            'currentSectionLabel' => self::SECTIONS[$section],
            'sections' => self::SECTIONS,
            'userEmail' => data_get($request->session()->get('boxipago'), 'email'),
            'machinesData' => $section === 'maquinas'
                ? $this->getMachinesData($request)
                : null,
            'planogramData' => $section === 'planograma'
                ? $this->getPlanogramData($request)
                : null,
        ]);
    }

    private function getMachinesData(Request $request): array
    {
        $payload = [];
        $machines = collect();
        $error = null;
        $totalMachines = 0;
        $sessionData = $request->session()->get('boxipago', []);
        $token = data_get($sessionData, 'token');
        $tokenType = data_get($sessionData, 'token_type', 'Bearer');

        if (! filled($token)) {
            $error = 'No hay un token activo para consultar las maquinas.';
        } else {
            try {
                $response = Http::acceptJson()
                    ->withToken($token, filled($tokenType) ? $tokenType : 'Bearer')
                    ->timeout(config('services.boxipago.timeout'))
                    ->get(config('services.boxipago.machine_url'));

                if ($response->successful()) {
                    $payload = $response->json();
                    $payload = is_array($payload) ? $payload : [];

                    $rawMachines = data_get($payload, 'laMaquinas', []);
                    $rawMachines = is_array($rawMachines) ? $rawMachines : [];
                    $machines = collect($rawMachines)
                        ->filter(fn (mixed $machine): bool => is_array($machine))
                        ->map(fn (array $machine): array => $this->buildMachineViewModel($machine))
                        ->values();
                    $totalMachines = (int) data_get($payload, 'tnTotal', $machines->count());
                } else {
                    $error = 'No se pudo obtener el listado de maquinas desde BOXIPAGO.';
                }
            } catch (ConnectionException) {
                $error = 'No se pudo conectar con la API de maquinas de BOXIPAGO.';
            }
        }

        if ($totalMachines === 0) {
            $totalMachines = $machines->count();
        }

        $lastPage = max((int) ceil(max($machines->count(), 1) / self::MACHINES_PER_PAGE), 1);
        $currentPage = min(max($request->integer('page', 1), 1), $lastPage);
        $paginator = new LengthAwarePaginator(
            $machines->forPage($currentPage, self::MACHINES_PER_PAGE)->values(),
            $machines->count(),
            self::MACHINES_PER_PAGE,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->except('page'),
            ],
        );

        return [
            'columns' => self::MACHINE_SUMMARY_COLUMNS,
            'paginator' => $paginator,
            'meta' => [
                'company' => data_get($payload, 'tnEmpresa'),
                'message' => data_get($payload, 'tcMensaje'),
                'total' => $totalMachines,
            ],
            'error' => $error,
        ];
    }

    private function getPlanogramData(Request $request): array
    {
        $payload = [];
        $planograms = collect();
        $error = null;
        $sessionData = $request->session()->get('boxipago', []);
        $token = data_get($sessionData, 'token');
        $tokenType = data_get($sessionData, 'token_type', 'Bearer');
        $machineId = max($request->integer('machine', 1), 1);

        if (! filled($token)) {
            $error = 'No hay un token activo para consultar el planograma.';
        } else {
            try {
                $response = Http::acceptJson()
                    ->withToken($token, filled($tokenType) ? $tokenType : 'Bearer')
                    ->timeout(config('services.boxipago.timeout'))
                    ->get(rtrim((string) config('services.boxipago.planogram_url'), '/') . '/' . $machineId);

                if ($response->successful()) {
                    $payload = $response->json();
                    $payload = is_array($payload) ? $payload : [];

                    $planograms = $this->extractPlanogramItems($payload)
                        ->map(fn (array $planogram): array => $this->buildPlanogramViewModel($planogram, $machineId))
                        ->values();
                } else {
                    $error = 'No se pudo obtener el planograma desde BOXIPAGO.';
                }
            } catch (ConnectionException) {
                $error = 'No se pudo conectar con la API de planograma de BOXIPAGO.';
            }
        }

        return [
            'machine_id' => $machineId,
            'items' => $planograms,
            'meta' => [
                'raw' => $payload,
                'active_count' => $planograms->where('is_active', true)->count(),
                'total' => $planograms->count(),
            ],
            'error' => $error,
        ];
    }

    private function buildMachineViewModel(array $machine): array
    {
        $latitude = $this->stringifyBackendValue(data_get($machine, 'Latitud'));
        $longitude = $this->stringifyBackendValue(data_get($machine, 'Longitud'));

        return [
            'summary' => [
                'machine_id' => $this->stringifyBackendValue(data_get($machine, 'Maquina')),
                'machine_name' => $this->stringifyBackendValue(data_get($machine, 'Nombre')),
                'machine_status' => $this->mapMachineStatus(data_get($machine, 'Estado')),
                'machine_location_text' => $this->stringifyBackendValue(data_get($machine, 'UbicacionTexto')),
                'machine_last_connection' => $this->stringifyBackendValue(data_get($machine, 'UltimaConexion')),
            ],
            'details' => $this->normalizeMachineDetails($machine),
            'map' => [
                'location' => $this->stringifyBackendValue(data_get($machine, 'Ubicacion')),
                'embed_url' => $this->buildOpenStreetMapEmbedUrl($latitude, $longitude),
                'external_url' => $this->buildExternalMapUrl($latitude, $longitude),
            ],
        ];
    }

    private function extractPlanogramItems(array $payload)
    {
        $candidates = [
            data_get($payload, 'planogramas'),
            data_get($payload, 'planograma'),
            data_get($payload, 'data.planogramas'),
            data_get($payload, 'data.planograma'),
            data_get($payload, 'data'),
            data_get($payload, 'items'),
            data_get($payload, 'results'),
            $payload,
        ];

        foreach ($candidates as $candidate) {
            if (is_array($candidate) && $this->isListArray($candidate)) {
                return collect($candidate)->filter(fn (mixed $item): bool => is_array($item));
            }

            if (is_array($candidate) && $candidate !== [] && ! $this->isListArray($candidate)) {
                return collect([$candidate]);
            }
        }

        return collect();
    }

    private function buildPlanogramViewModel(array $planogram, int $machineId): array
    {
        $name = $this->firstFilledValue([
            data_get($planogram, 'Nombre'),
            data_get($planogram, 'nombre'),
            data_get($planogram, 'tcNombre'),
            data_get($planogram, 'Descripcion'),
            data_get($planogram, 'descripcion'),
            data_get($planogram, 'Planograma'),
            data_get($planogram, 'planograma'),
        ]);

        $identifier = $this->firstFilledValue([
            data_get($planogram, 'Id'),
            data_get($planogram, 'ID'),
            data_get($planogram, 'id'),
            data_get($planogram, 'Planograma'),
            data_get($planogram, 'planograma'),
            data_get($planogram, 'tcPlanograma'),
        ]);

        $planogramMachineId = $this->firstFilledValue([
            data_get($planogram, 'Maquina'),
            data_get($planogram, 'maquina'),
            data_get($planogram, 'machine_id'),
            data_get($planogram, 'MachineId'),
        ]);

        return [
            'title' => $name !== '' ? $name : ('Planograma ' . ($identifier !== '' ? $identifier : ($planogramMachineId !== '' ? $planogramMachineId : (string) $machineId))),
            'identifier' => $identifier,
            'machine_id' => $planogramMachineId !== '' ? $planogramMachineId : (string) $machineId,
            'is_active' => $this->isTruthyPlanogramValue(
                data_get($planogram, 'Activo')
                    ?? data_get($planogram, 'activo')
                    ?? data_get($planogram, 'Estado')
                    ?? data_get($planogram, 'estado')
                    ?? data_get($planogram, 'is_active')
                    ?? data_get($planogram, 'active')
            ),
            'details' => $this->normalizePlanogramDetails($planogram),
            'raw' => $planogram,
        ];
    }

    private function normalizeMachineDetails(array $machine): array
    {
        $details = [];

        foreach ($machine as $key => $value) {
            if (in_array($key, ['Latitud', 'Longitud'], true)) {
                continue;
            }

            $details[] = [
                'key' => $this->detailLabel((string) $key),
                'value' => $this->stringifyBackendValue($value),
            ];
        }

        return $details;
    }

    private function normalizePlanogramDetails(array $planogram): array
    {
        $details = [];

        foreach ($planogram as $key => $value) {
            $details[] = [
                'key' => $this->detailLabel((string) $key),
                'value' => $this->stringifyBackendValue($value),
            ];
        }

        return $details;
    }

    private function detailLabel(string $key): string
    {
        return match ($key) {
            'created_at' => 'Creado el',
            'updated_at' => 'Actualizado en',
            default => $key,
        };
    }

    private function mapMachineStatus(mixed $value): string
    {
        return match ((string) $value) {
            '1' => 'Activa',
            '0' => 'Desconectada',
            default => $this->stringifyBackendValue($value),
        };
    }

    private function buildOpenStreetMapEmbedUrl(string $latitude, string $longitude): ?string
    {
        if ($latitude === '' || $longitude === '' || ! is_numeric($latitude) || ! is_numeric($longitude)) {
            return null;
        }

        $lat = (float) $latitude;
        $lon = (float) $longitude;
        $delta = 0.005;
        $bbox = implode(',', [
            $lon - $delta,
            $lat - $delta,
            $lon + $delta,
            $lat + $delta,
        ]);
        $query = http_build_query([
            'bbox' => $bbox,
            'layer' => 'mapnik',
            'marker' => $lat . ',' . $lon,
        ]);

        return 'https://www.openstreetmap.org/export/embed.html?' . $query;
    }

    private function buildExternalMapUrl(string $latitude, string $longitude): ?string
    {
        if ($latitude === '' || $longitude === '' || ! is_numeric($latitude) || ! is_numeric($longitude)) {
            return null;
        }

        return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($latitude . ',' . $longitude);
    }

    private function stringifyBackendValue(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
    }

    private function firstFilledValue(array $candidates): string
    {
        foreach ($candidates as $candidate) {
            $value = $this->stringifyBackendValue($candidate);

            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    private function isTruthyPlanogramValue(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $normalized = strtolower(trim($this->stringifyBackendValue($value)));

        return in_array($normalized, ['1', 'true', 'activo', 'activa', 'active', 'si', 'yes'], true);
    }

    private function isListArray(array $value): bool
    {
        if ($value === []) {
            return true;
        }

        return array_keys($value) === range(0, count($value) - 1);
    }
}
