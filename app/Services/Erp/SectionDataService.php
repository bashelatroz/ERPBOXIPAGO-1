<?php

namespace App\Services\Erp;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SectionDataService
{

    private const MACHINES_PER_PAGE = 6;

    private const MACHINE_DEFAULT_COLUMNS = [
        'machine_id' => 'MAQUINA',
        'company_id' => 'EMPRESA',
        'machine_code' => 'CODIGO',
        'machine_location' => 'LOCACION',
        'machine_status' => 'ESTADO',
        'has_pin' => 'TIENE PIN',
        'created_at' => 'FECHA CREACION',
    ];

    private const SALES_PER_PAGE = 10;
    private const SALES_PER_PAGE_OPTIONS = [10, 20, 50, 100];

    private const SALES_DEFAULT_COLUMNS = [
        'tnPedido' => 'PEDIDO',
        'tnVenta' => 'VENTA',
        'tcMaquina' => 'MAQUINA',
        'tcProducto' => 'PRODUCTO',
        'tcCodigoCelda' => 'CELDA',
        'tnCantidad' => 'CANTIDAD',
        'tnPrecioTotal' => 'TOTAL',
        'tcEstado' => 'ESTADO',
        'ltFechaCreacion' => 'FECHA',
    ];

    public function getMachinesData(Request $request): array
    {
        if (! $this->isEndpointEnabled('machines')) {
            return $this->disabledMachinesData($request);
        }

        if (! filled((string) config('services.boxipago.machine_url'))) {
            return $this->disabledMachinesData($request, 'No se configuro la URL de maquinas del backend.');
        }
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
                    ->withHeaders(['Content-Type' => 'application/json'])
                    ->withToken($token, filled($tokenType) ? $tokenType : 'Bearer')
                    ->timeout(config('services.boxipago.timeout'))
                    ->get(config('services.boxipago.machine_url'));

                if ($response->successful()) {
                    $payload = $response->json();
                    $payload = is_array($payload) ? $payload : [];
                    $rawMachines = $this->extractMachineItems($payload);

                    $machines = collect($rawMachines)
                        ->filter(fn (mixed $machine): bool => is_array($machine))
                        ->map(fn (array $machine): array => $this->buildMachineViewModel($machine))
                        ->values();

                    if ($machines->isEmpty() && $payload !== []) {
                        $error = 'La API de maquinas respondio, pero no se detectaron registros compatibles para mostrar.';
                        Log::warning('ERP maquinas sin filas parseables', [
                            'payload_keys' => array_keys($payload),
                            'payload_sample' => $payload,
                        ]);
                    }

                    $totalMachines = (int) data_get($payload, 'values.total', data_get($payload, 'tnTotal', $machines->count()));
                } elseif ($this->responseRequiresReauthentication($response)) {
                    return $this->unauthorizedMachinesData($request);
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

        return [
            'columns' => self::MACHINE_DEFAULT_COLUMNS,
            'paginator' => new LengthAwarePaginator(
                $machines->forPage($currentPage, self::MACHINES_PER_PAGE)->values(),
                $machines->count(),
                self::MACHINES_PER_PAGE,
                $currentPage,
                ['path' => $request->url(), 'query' => $request->except('page')],
            ),
            'meta' => [
                'company' => data_get($payload, 'values.maquinas.0.tnEmpresa', data_get($payload, 'tnEmpresa')),
                'message' => data_get($payload, 'message', data_get($payload, 'tcMensaje')),
                'total' => $totalMachines,
            ],
            'error' => $error,
            'unauthorized' => false,
        ];
    }


    public function getSalesData(Request $request): array
    {
        if (! $this->isEndpointEnabled('sales')) {
            return $this->disabledSalesData($request);
        }

        if (! filled((string) config('services.boxipago.sales_url'))) {
            return $this->disabledSalesData($request, 'No se configuro la URL de ventas del backend.');
        }

        $payload = [];
        $error = null;
        $sessionData = $request->session()->get('boxipago', []);
        $token = data_get($sessionData, 'token');
        $tokenType = data_get($sessionData, 'token_type', 'Bearer');
        $selectedMachine = trim((string) $request->query('tnMaquina', ''));
        $selectedProduct = trim((string) $request->query('tnProducto', ''));
        $selectedDateFrom = trim((string) $request->query('fechaDesde', ''));
        $selectedDateTo = trim((string) $request->query('fechaHasta', ''));
        $requestedPerPage = max($request->integer('perPage', self::SALES_PER_PAGE), 1);
        $salesPerPage = in_array($requestedPerPage, self::SALES_PER_PAGE_OPTIONS, true) ? $requestedPerPage : self::SALES_PER_PAGE;

        $buildSalesResult = function (array $rawRows, array $payloadSource, ?string $errorMessage, bool $skipApiHydration) use (
            $request,
            $token,
            $tokenType,
            $selectedMachine,
            $selectedProduct,
            $selectedDateFrom,
            $selectedDateTo,
            $salesPerPage,
        ): array {
            $rows = collect($rawRows)
                ->filter(fn (mixed $sale): bool => is_array($sale))
                ->sortByDesc(fn (array $sale): int => (int) $this->firstFilledValue([
                    data_get($sale, 'taPedido.tnPedido'),
                    data_get($sale, 'tnPedido'),
                    data_get($sale, 'taVenta.tnVenta'),
                    data_get($sale, 'tnVenta'),
                ]))
                ->values();

            $filterOptions = $this->buildSalesFilterOptions($rows->all());

            $filtered = $rows->filter(function (array $sale) use ($selectedMachine, $selectedProduct, $selectedDateFrom, $selectedDateTo): bool {
                if ($selectedMachine !== '' && $this->extractSaleMachineFilterValue($sale) !== $selectedMachine) {
                    return false;
                }

                if (! $this->saleMatchesProductFilter($sale, $selectedProduct)) {
                    return false;
                }

                return $this->saleMatchesDateRange($sale, $selectedDateFrom, $selectedDateTo);
            })->values();

            $expandedRows = $filtered->flatMap(function (array $sale): array {
                $details = $this->extractSaleDetails($sale);

                if ($details === []) {
                    return [[
                        'sale' => $sale,
                        'detail' => null,
                    ]];
                }

                return array_map(fn (array $detail): array => [
                    'sale' => $sale,
                    'detail' => $detail,
                ], $details);
            })->values();

            $totalRows = $expandedRows->count();
            $lastPage = max((int) ceil(max($totalRows, 1) / $salesPerPage), 1);
            $currentPage = min(max($request->integer('page', 1), 1), $lastPage);

            $pageSales = $expandedRows->forPage($currentPage, $salesPerPage)->values();
            $machineNamesById = $this->resolveSalesMachineNames($filtered->all());

            if (! $skipApiHydration && filled($token)) {
                $machineNamesById = $this->hydrateSalesMachineNamesFromApi(
                    $filtered->all(),
                    $machineNamesById,
                    $token,
                    filled($tokenType) ? $tokenType : 'Bearer',
                );
            }

            $sales = $pageSales->map(fn (array $row): array => $this->buildSaleViewModel(
                $row['sale'],
                $machineNamesById,
                is_array($row['detail'] ?? null) ? $row['detail'] : null,
            ))->values();

            return [
                'columns' => self::SALES_DEFAULT_COLUMNS,
                'paginator' => new LengthAwarePaginator(
                    $sales,
                    $totalRows,
                    $salesPerPage,
                    $currentPage,
                    ['path' => $request->url(), 'query' => $request->except('page')],
                ),
                'meta' => [
                    'message' => data_get($payloadSource, 'message', data_get($payloadSource, 'tcMensaje')),
                    'total' => (int) data_get($payloadSource, 'values.total', $totalRows),
                    'filtered_total' => $totalRows,
                    'filters' => [
                        'tnMaquina' => $selectedMachine,
                        'tnProducto' => $selectedProduct,
                        'fechaDesde' => $selectedDateFrom,
                        'fechaHasta' => $selectedDateTo,
                        'perPage' => (string) $salesPerPage,
                    ],
                    'per_page_options' => array_map('strval', self::SALES_PER_PAGE_OPTIONS),
                    'filter_options' => $filterOptions,
                ],
                'error' => $errorMessage,
                'unauthorized' => false,
            ];
        };

        if (! filled($token)) {
            return $this->disabledSalesData($request, 'No hay un token activo para consultar las ventas.');
        }

        try {
            $response = Http::acceptJson()
                ->withHeaders(['Content-Type' => 'application/json'])
                ->withToken($token, filled($tokenType) ? $tokenType : 'Bearer')
                ->timeout(config('services.boxipago.timeout'))
                ->get(config('services.boxipago.sales_url'));

            if ($response->successful()) {
                $payload = $response->json();
                $payload = is_array($payload) ? $payload : [];
                $rowsSource = $this->extractSalesItems($payload);

                $request->session()->put('boxipago.sales_last_success', [
                    'payload' => $payload,
                    'rows' => $rowsSource,
                    'cached_at' => now()->toDateTimeString(),
                ]);

                return $buildSalesResult($rowsSource, $payload, null, false);
            }

            if ($this->responseRequiresReauthentication($response)) {
                return $this->unauthorizedSalesData($request);
            }

            $error = 'No se pudo obtener el listado de ventas desde BOXIPAGO.';
        } catch (ConnectionException $exception) {
            Log::warning('ERP ventas sin conexion', [
                'endpoint' => config('services.boxipago.sales_url'),
                'message' => $exception->getMessage(),
            ]);

            $error = str_contains(strtolower($exception->getMessage()), 'curl error 28')
                ? 'La API de ventas tardo demasiado en responder (timeout). Endpoint: '.config('services.boxipago.sales_url')
                : 'No se pudo conectar con la API de ventas de BOXIPAGO. Endpoint: '.config('services.boxipago.sales_url');
        }

        $cachedSales = $request->session()->get('boxipago.sales_last_success');
        if (is_array($cachedSales) && is_array(data_get($cachedSales, 'rows'))) {
            $cacheDate = (string) data_get($cachedSales, 'cached_at', '');
            $cacheLabel = $cacheDate !== '' ? ' (cache: '.$cacheDate.')' : '';
            return $buildSalesResult(
                data_get($cachedSales, 'rows', []),
                is_array(data_get($cachedSales, 'payload')) ? data_get($cachedSales, 'payload') : [],
                ($error ?? 'No se pudo actualizar ventas en tiempo real.').' Mostrando ultimo resultado guardado'.$cacheLabel.'.',
                true,
            );
        }

        return [
            'columns' => self::SALES_DEFAULT_COLUMNS,
            'paginator' => new LengthAwarePaginator([], 0, $salesPerPage, 1, [
                'path' => $request->url(),
                'query' => $request->except('page'),
            ]),
            'meta' => [
                'message' => data_get($payload, 'message', data_get($payload, 'tcMensaje')),
                'total' => 0,
                'filtered_total' => 0,
                'filters' => [
                    'tnMaquina' => $selectedMachine,
                    'tnProducto' => $selectedProduct,
                    'fechaDesde' => $selectedDateFrom,
                    'fechaHasta' => $selectedDateTo,
                        'perPage' => (string) $salesPerPage,
                ],
                'per_page_options' => array_map('strval', self::SALES_PER_PAGE_OPTIONS),
                'filter_options' => ['maquinas' => [], 'productos' => []],
            ],
            'error' => $error,
            'unauthorized' => false,
        ];
    }
        public function getPlanogramData(Request $request): array
    {
        if (! $this->isEndpointEnabled('planograms')) {
            return $this->disabledPlanogramData($request);
        }

        if (! filled((string) config('services.boxipago.planogram_url'))) {
            return $this->disabledPlanogramData($request, 'No se configuro la URL de planograma del backend.');
        }

        $payload = [];
        $error = null;
        $planograms = collect();
        $sessionData = $request->session()->get('boxipago', []);
        $token = data_get($sessionData, 'token');
        $tokenType = data_get($sessionData, 'token_type', 'Bearer');

        if (! filled($token)) {
            return [
                'tnMaquina' => max($request->integer('machine', 1), 1),
                'machine_id' => max($request->integer('machine', 1), 1),
                'selected_planogram_id' => '',
                'items' => collect(),
                'machine_options' => collect(),
                'planogram_options' => collect(),
                'meta' => ['raw' => [], 'active_count' => 0, 'total' => 0],
                'error' => 'No hay un token activo para consultar el planograma.',
                'unauthorized' => false,
            ];
        }

        [$machineOptions, $machineError, $machineUnauthorized] = $this->fetchMachineOptions($token, $tokenType);

        if ($machineUnauthorized) {
            return $this->unauthorizedPlanogramData($request);
        }

        $selectedMachineId = $this->resolveSelectedMachineId($request, $machineOptions);

        try {
            $response = Http::acceptJson()
                ->withHeaders(['Content-Type' => 'application/json'])
                ->withToken($token, filled($tokenType) ? $tokenType : 'Bearer')
                ->timeout(config('services.boxipago.timeout'))
                ->get(rtrim((string) config('services.boxipago.planogram_url'), '/').'/'.$selectedMachineId.'/planograma');

            if ($response->successful()) {
                $payload = $response->json();
                $payload = is_array($payload) ? $payload : [];

                $planograms = $this->extractPlanogramItems($payload)
                    ->map(fn (array $planogram): array => $this->buildPlanogramViewModel($planogram, $selectedMachineId))
                    ->filter(fn (array $planogram): bool => (string) data_get($planogram, 'machine_id') === '' || (string) data_get($planogram, 'machine_id') === (string) $selectedMachineId)
                    ->values();
            } elseif ($this->responseRequiresReauthentication($response)) {
                return $this->unauthorizedPlanogramData($request, $selectedMachineId);
            } else {
                $error = 'No se pudo obtener el planograma desde BOXIPAGO.';
            }
        } catch (ConnectionException) {
            $error = 'No se pudo conectar con la API de planograma de BOXIPAGO.';
        }

        $selectedPlanogram = $planograms->first();
        $selectedPlanogramId = is_array($selectedPlanogram)
            ? (string) data_get($selectedPlanogram, 'identifier', '')
            : '';

        if (is_array($selectedPlanogram)) {
            $planograms = collect([$selectedPlanogram]);
        } else {
            $planograms = collect();
        }

        $planogramOptions = is_array($selectedPlanogram)
            ? collect([[
                'identifier' => $selectedPlanogramId,
                'title' => (string) data_get($selectedPlanogram, 'title', 'Planograma'),
                'is_active' => (bool) data_get($selectedPlanogram, 'is_active', true),
                'machine_id' => (string) data_get($selectedPlanogram, 'machine_id', $selectedMachineId),
            ]])
            : collect();

        if ($error === null && $machineError !== null) {
            $error = $machineError;
        }

        return [
            'tnMaquina' => $selectedMachineId,
            'machine_id' => $selectedMachineId,
            'selected_planogram_id' => $selectedPlanogramId,
            'items' => $planograms,
            'machine_options' => $machineOptions,
            'planogram_options' => $planogramOptions,
            'meta' => [
                'raw' => $payload,
                'active_count' => $planogramOptions->where('is_active', true)->count(),
                'total' => $planogramOptions->count(),
            ],
            'error' => $error,
            'unauthorized' => false,
        ];
    }
    private function fetchMachineOptions(string $token, string $tokenType): array
    {
        try {
            $response = Http::acceptJson()
                    ->withHeaders(['Content-Type' => 'application/json'])
                    ->withToken($token, filled($tokenType) ? $tokenType : 'Bearer')
                    ->timeout(config('services.boxipago.timeout'))
                    ->get(config('services.boxipago.machine_url'));

            if (! $response->successful()) {
                if ($this->responseRequiresReauthentication($response)) {
                    return [collect(), 'La sesion expiro. Vuelve a iniciar sesion.', true];
                }

                return [collect(), 'No se pudo obtener el listado de maquinas para filtrar el planograma.', false];
            }

            $payload = $response->json();
            $payload = is_array($payload) ? $payload : [];
            $rawMachines = $this->extractMachineItems($payload);

            $machineOptions = collect($rawMachines)
                ->filter(fn (mixed $machine): bool => is_array($machine))
                ->map(function (array $machine): array {
                    $machineId = $this->firstFilledValue([
                        data_get($machine, 'tnMaquina'),
                        data_get($machine, 'Maquina'),
                        data_get($machine, 'id'),
                    ]);
                    $name = $this->firstFilledValue([
                        data_get($machine, 'tcCodigo'),
                        data_get($machine, 'Nombre'),
                        data_get($machine, 'tcNombre'),
                        data_get($machine, 'nombre'),
                    ]);

                    return [
                        'tnMaquina' => $machineId,
                        'label' => $name !== '' ? $name : 'Maquina '.$machineId,
                        'tnTipoMaquina' => $this->firstPositiveInteger([
                            data_get($machine, 'tnTipoMaquina'),
                            data_get($machine, 'TipoMaquina'),
                            data_get($machine, 'tipo_maquina'),
                        ]),
                    ];
                })
                ->filter(fn (array $machine): bool => $machine['tnMaquina'] !== '')
                ->unique('tnMaquina')
                ->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)
                ->values();

            return [$machineOptions, null, false];
        } catch (ConnectionException) {
            return [collect(), 'No se pudo conectar con la API de maquinas para filtrar el planograma.', false];
        }
    }
    private function fetchPlanogramOptions(string $token, string $tokenType, int $machineId, Collection $fallbackPlanograms): array
    {
        try {
            $response = Http::acceptJson()
                ->withToken($token, filled($tokenType) ? $tokenType : 'Bearer')
                ->timeout(config('services.boxipago.timeout'))
                ->get(config('services.boxipago.planogram_index_url'), [
                    'machine' => $machineId,
                    'tnMaquina' => $machineId,
                ]);

            if (! $response->successful()) {
                if ($this->responseRequiresReauthentication($response)) {
                    return [collect(), 'La sesion expiro. Vuelve a iniciar sesion.', true];
                }

                return [$fallbackPlanograms->values(), null, false];
            }

            $payload = $response->json();
            $payload = is_array($payload) ? $payload : [];
            $options = $this->extractPlanogramItems($payload)
                ->map(fn (array $planogram): array => $this->buildPlanogramViewModel($planogram, $machineId))
                ->filter(fn (array $planogram): bool => (string) data_get($planogram, 'machine_id') === (string) $machineId)
                ->unique('identifier')
                ->values();

            return [$options->isEmpty() ? $fallbackPlanograms->values() : $options, null, false];
        } catch (ConnectionException) {
            return [$fallbackPlanograms->values(), null, false];
        }
    }

    private function fetchPlanogramCellsProductData(string $token, string $tokenType, string $planogramId): array
    {
        $resolvedPlanogramId = $this->firstPositiveInteger([$planogramId]);

        if ($resolvedPlanogramId === null) {
            return [collect(), 'No se pudo identificar el planograma seleccionado para cargar sus celdas.', false];
        }

        try {
            $response = Http::acceptJson()
                ->withToken($token, filled($tokenType) ? $tokenType : 'Bearer')
                ->timeout(config('services.boxipago.timeout'))
                ->get(rtrim((string) config('services.boxipago.planogram_index_url'), '/').'/'.$resolvedPlanogramId.'/celdas-producto');

            if (! $response->successful()) {
                if ($this->responseRequiresReauthentication($response)) {
                    return [collect(), 'La sesion expiro. Vuelve a iniciar sesion.', true];
                }

                return [collect(), 'No se pudieron cargar las celdas-producto del planograma.', false];
            }

            $payload = $response->json();
            $payload = is_array($payload) ? $payload : [];

            return [$this->extractPlanogramCellProductItems($payload), null, false];
        } catch (ConnectionException) {
            return [collect(), 'No se pudo conectar con la API de celdas-producto de BOXIPAGO.', false];
        }
    }

    private function mergeCellsWithProductInPlanogram(array $planogram, Collection $cellsWithProduct): array
    {
        if ($cellsWithProduct->isEmpty()) {
            return $planogram;
        }

        $resolvedCells = $cellsWithProduct
            ->filter(fn (mixed $cell): bool => is_array($cell))
            ->groupBy(fn (array $cell): string => $this->firstFilledValue([
                data_get($cell, 'tnPlanogramaCelda'),
                data_get($cell, 'PlanogramaCelda'),
                data_get($cell, 'planograma_celda'),
                data_get($cell, 'idCelda'),
                $this->normalizePlanogramLabel($this->firstFilledValue([
                    data_get($cell, 'tcEtiquetaLogica'),
                    data_get($cell, 'tcEtiquetaLogica'),
                    data_get($cell, 'tcCodigoComercial'),
                    data_get($cell, 'CodigoComercial'),
                ])),
                (string) $this->firstPositiveInteger([
                    data_get($cell, 'tnFilaLogica'),
                    data_get($cell, 'FilaLogica'),
                    data_get($cell, 'tnFila'),
                    data_get($cell, 'Fila'),
                ]).'-'.(string) $this->firstPositiveInteger([
                    data_get($cell, 'tnColumnaLogica'),
                    data_get($cell, 'ColumnaLogica'),
                    data_get($cell, 'tnColumna'),
                    data_get($cell, 'Columna'),
                ]),
            ]))
            ->map(function (Collection $group): array {
                $selected = $group
                    ->sortByDesc(fn (array $cell): int => (int) data_get($cell, 'toInventario.tnCantidad', 0))
                    ->sortByDesc(fn (array $cell): int => data_get($cell, 'toInventario') !== null ? 1 : 0)
                    ->first();

                return is_array($selected) ? $selected : [];
            })
            ->filter(fn (array $cell): bool => $cell !== [])
            ->values();

        $cellsByLabel = $resolvedCells->keyBy(fn (array $cell): string => $this->normalizePlanogramLabel($this->firstFilledValue([
            data_get($cell, 'tcEtiquetaLogica'),
            data_get($cell, 'tcCodigoComercial'),
            data_get($cell, 'CodigoComercial'),
        ])));

        $cellsById = $resolvedCells->keyBy(fn (array $cell): string => $this->firstFilledValue([
            data_get($cell, 'tnPlanogramaCelda'),
            data_get($cell, 'PlanogramaCelda'),
            data_get($cell, 'planograma_celda'),
            data_get($cell, 'idCelda'),
        ]));

        $cellsByPosition = $resolvedCells->keyBy(fn (array $cell): string => (string) $this->firstPositiveInteger([
            data_get($cell, 'tnFilaLogica'),
            data_get($cell, 'FilaLogica'),
            data_get($cell, 'tnFila'),
            data_get($cell, 'Fila'),
        ]).'-'.(string) $this->firstPositiveInteger([
            data_get($cell, 'tnColumnaLogica'),
            data_get($cell, 'ColumnaLogica'),
            data_get($cell, 'tnColumna'),
            data_get($cell, 'Columna'),
        ]));

        $updatedSlots = collect(is_array(data_get($planogram, 'layout.slots')) ? data_get($planogram, 'layout.slots') : [])
            ->map(function (array $slot) use ($cellsByLabel, $cellsById, $cellsByPosition): array {
                $slotLabel = (string) data_get($slot, 'label');
                $slotCellId = $this->firstFilledValue([data_get($slot, 'cell_id')]);
                $positionKey = (string) data_get($slot, 'row', '').'-'.(string) data_get($slot, 'column', '');
                $cell = $slotCellId !== '' ? $cellsById->get($slotCellId) : null;

                if (! is_array($cell)) {
                    $cell = $cellsByLabel->get($this->normalizePlanogramLabel($slotLabel));
                }

                if (! is_array($cell)) {
                    $cell = $cellsByPosition->get($positionKey);
                }

                if (! is_array($cell)) {
                    return $slot;
                }

                return [
                    ...$slot,
                    'cell_id' => $this->firstFilledValue([
                        data_get($cell, 'tnPlanogramaCelda'),
                        data_get($slot, 'cell_id'),
                    ]),
                    'enabled' => $this->isTruthyPlanogramValue(
                        data_get($cell, 'lbCeldaEstado') ?? data_get($cell, 'lbEstado') ?? data_get($slot, 'enabled')
                    ),
                    'capacity_grams' => (int) ($this->firstPositiveInteger([
                        data_get($cell, 'tnCapacidadMaxGramos'),
                        data_get($cell, 'tnCapacidad'),
                        data_get($slot, 'capacity_grams'),
                    ]) ?? 0),
                    'product_id' => $this->firstFilledValue([
                        data_get($cell, 'toInventario.tnProducto'),
                        data_get($cell, 'tnProducto'),
                        data_get($cell, 'Producto'),
                        data_get($cell, 'producto'),
                    ]),
                    'product_name' => $this->firstFilledValue([
                        data_get($cell, 'toInventario.tcProductoNombre'),
                        data_get($cell, 'tcNombreProducto'),
                        data_get($cell, 'NombreProducto'),
                        data_get($cell, 'tcProductoNombre'),
                        data_get($cell, 'ProductoNombre'),
                        data_get($cell, 'tcNombre'),
                        data_get($cell, 'producto.tcNombre'),
                        data_get($cell, 'producto.Nombre'),
                    ]),
                    'product_price' => $this->firstFilledValue([
                        data_get($cell, 'toInventario.tnProductoPrecio'),
                        data_get($cell, 'tnPrecioProducto'),
                        data_get($cell, 'PrecioProducto'),
                        data_get($cell, 'tcProductoPrecio'),
                        data_get($cell, 'ProductoPrecio'),
                        data_get($cell, 'tnPrecio'),
                        data_get($cell, 'producto.Precio'),
                        data_get($cell, 'producto.tnPrecio'),
                    ]),
                    'stock_quantity' => max((int) data_get($cell, 'toInventario.tnCantidad', 0), 0),
                    'product_image' => $this->firstFilledValue([
                        data_get($cell, 'tcImagenProducto'),
                    data_get($cell, 'taProducto.tcImagenUrlPrincipal'),
                        data_get($cell, 'ImagenProducto'),
                        data_get($cell, 'tcProductoImagen'),
                        data_get($cell, 'ProductoImagen'),
                        data_get($cell, 'tcImagen'),
                        data_get($cell, 'producto.Imagen'),
                        data_get($cell, 'producto.tcImagen'),
                    ]),
                    'physical_code' => $this->firstFilledValue([
                        data_get($cell, 'tcCodigoFisico'),
                        data_get($slot, 'physical_code'),
                    ]),
                    'commercial_code' => $this->firstFilledValue([
                        data_get($cell, 'tcEtiquetaLogica'),
                        data_get($cell, 'tcCodigoComercial'),
                        data_get($slot, 'commercial_code'),
                        $slotLabel,
                    ]),
                ];
            })
            ->values()
            ->all();

        data_set($planogram, 'layout.slots', $updatedSlots);

        return $planogram;
    }

    private function resolveSelectedMachineId(Request $request, Collection $machineOptions): int
    {
        $requestedMachineId = $request->integer('machine', 0);

        if ($requestedMachineId > 0 && $machineOptions->contains(fn (array $machine): bool => (int) ($machine['tnMaquina'] ?? $machine['id'] ?? 0) === $requestedMachineId)) {
            return $requestedMachineId;
        }

        if ($machineOptions->isNotEmpty()) {
            return (int) ($machineOptions->first()['tnMaquina'] ?? $machineOptions->first()['id'] ?? 1);
        }

        return max($request->integer('machine', 1), 1);
    }
    private function resolveSelectedPlanogramId(Request $request, Collection $planogramOptions, Collection $fallbackPlanograms): string
    {
        $requestedPlanogramId = $this->stringifyBackendValue($request->query('planogram'));

        if ($requestedPlanogramId !== '' && $planogramOptions->contains(fn (array $planogram): bool => (string) data_get($planogram, 'identifier') === $requestedPlanogramId)) {
            return $requestedPlanogramId;
        }

        $activePlanogram = $planogramOptions->first(fn (array $planogram): bool => data_get($planogram, 'is_active') === true);

        if (is_array($activePlanogram) && $this->stringifyBackendValue(data_get($activePlanogram, 'identifier')) !== '') {
            return (string) data_get($activePlanogram, 'identifier');
        }

        $activeFallback = $fallbackPlanograms->first(fn (array $planogram): bool => data_get($planogram, 'is_active') === true);

        if (is_array($activeFallback) && $this->stringifyBackendValue(data_get($activeFallback, 'identifier')) !== '') {
            return (string) data_get($activeFallback, 'identifier');
        }

        $firstPlanogram = $planogramOptions->first() ?: $fallbackPlanograms->first();

        return is_array($firstPlanogram)
            ? $this->stringifyBackendValue(data_get($firstPlanogram, 'identifier'))
            : '';
    }


    private function extractSalesItems(array $payload): array
    {
        $candidates = [
            data_get($payload, 'values.ventas'),
            data_get($payload, 'values.items'),
            data_get($payload, 'ventas'),
            data_get($payload, 'items'),
            data_get($payload, 'data.ventas'),
            data_get($payload, 'data.items'),
            data_get($payload, 'data'),
            data_get($payload, 'results'),
            $payload,
        ];

        foreach ($candidates as $candidate) {
            if (is_array($candidate) && $this->isListArray($candidate)) {
                return array_values(array_filter($candidate, fn (mixed $item): bool => is_array($item)));
            }
        }

        return [];
    }
    private function buildSalesFilterOptions(array $sales): array
    {
        $machineOptions = collect($sales)
            ->map(fn (array $sale): array => [
                'value' => $this->extractSaleMachineFilterValue($sale),
                'label' => $this->firstFilledValue([
                    data_get($sale, 'taPedido.tcCodigoMaquina'),
                    data_get($sale, 'tcCodigoMaquina'),
                    data_get($sale, 'tcMaquina'),
                ]),
            ])
            ->filter(fn (array $row): bool => $row['value'] !== '' && $row['label'] !== '')
            ->unique('value')
            ->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();

        $productOptions = collect($sales)
            ->flatMap(function (array $sale): array {
                $details = $this->extractSaleDetails($sale);
                if ($details !== []) {
                    return collect($details)->map(fn (array $detail): array => [
                        'value' => $this->firstFilledValue([data_get($detail, 'tnProducto'), data_get($detail, 'tcProducto')]),
                        'label' => $this->firstFilledValue([data_get($detail, 'tcProducto'), data_get($detail, 'tcNombreProducto')]),
                    ])->all();
                }

                return [[
                    'value' => $this->firstFilledValue([data_get($sale, 'tnProducto'), data_get($sale, 'tcProducto')]),
                    'label' => $this->firstFilledValue([data_get($sale, 'tcProducto'), data_get($sale, 'tcNombreProducto')]),
                ]];
            })
            ->filter(fn (array $row): bool => $row['value'] !== '' && $row['label'] !== '')
            ->unique('value')
            ->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();

        return [
            'maquinas' => $machineOptions,
            'productos' => $productOptions,
        ];
    }

    private function extractSaleMachineFilterValue(array $sale): string
    {
        return $this->firstFilledValue([
            data_get($sale, 'taPedido.tnMaquina'),
            data_get($sale, 'taMaquina.tnMaquina'),
            data_get($sale, 'taMaquina.Maquina'),
            data_get($sale, 'tnMaquina'),
            data_get($sale, 'maquina.tnMaquina'),
            data_get($sale, 'taPedido.Maquina'),
            data_get($sale, 'Maquina'),
        ]);
    }
    private function saleMatchesProductFilter(array $sale, string $selectedProduct): bool
    {
        if ($selectedProduct === '') {
            return true;
        }

        foreach ($this->extractSaleDetails($sale) as $detail) {
            $value = $this->firstFilledValue([data_get($detail, 'tnProducto'), data_get($detail, 'tcProducto')]);
            if ($value === $selectedProduct) {
                return true;
            }
        }

        return $this->firstFilledValue([data_get($sale, 'tnProducto'), data_get($sale, 'tcProducto')]) === $selectedProduct;
    }

    private function saleMatchesDateRange(array $sale, string $dateFrom, string $dateTo): bool
    {
        if ($dateFrom === '' && $dateTo === '') {
            return true;
        }

        $rawDate = $this->firstFilledValue([
            data_get($sale, 'taVenta.ltFechaCreacion'),
            data_get($sale, 'taPedido.ltFechaCreacion'),
            data_get($sale, 'ltFechaCreacion'),
        ]);

        if ($rawDate === '') {
            return false;
        }

        $saleDate = strtotime(substr($rawDate, 0, 10));
        if ($saleDate === false) {
            return false;
        }

        if ($dateFrom !== '') {
            $fromTime = strtotime($dateFrom);
            if ($fromTime !== false && $saleDate < $fromTime) {
                return false;
            }
        }

        if ($dateTo !== '') {
            $toTime = strtotime($dateTo);
            if ($toTime !== false && $saleDate > $toTime) {
                return false;
            }
        }

        return true;
    }

    private function resolveSalesMachineNames(array $rawSales): array
    {
        $machineNamesById = [];

        foreach ($rawSales as $sale) {
            if (! is_array($sale)) {
                continue;
            }

            $machineId = $this->extractSaleMachineFilterValue($sale);
            if ($machineId === '') {
                continue;
            }

            $machineName = $this->firstFilledValue([
                data_get($sale, 'taPedido.tcCodigoMaquina'),
                data_get($sale, 'taPedido.tcMaquina'),
                data_get($sale, 'taMaquina.tcCodigo'),
                data_get($sale, 'taMaquina.tcNombre'),
                data_get($sale, 'taMaquina.Nombre'),
                data_get($sale, 'taPedido.toMaquina.tcCodigo'),
                data_get($sale, 'taPedido.toMaquina.tcNombre'),
                data_get($sale, 'tcCodigoMaquina'),
                data_get($sale, 'tcMaquina'),
            ]);

            if ($machineName !== '') {
                $machineNamesById[$machineId] = $machineName;
            }
        }

        return $machineNamesById;
    }

    private function hydrateSalesMachineNamesFromApi(
        array $rawSales,
        array $machineNamesById,
        string $token,
        string $tokenType,
    ): array {
        $missingMachineIds = collect($rawSales)
            ->filter(fn (mixed $sale): bool => is_array($sale))
            ->map(fn (array $sale): string => $this->extractSaleMachineFilterValue($sale))
            ->filter(fn (string $machineId): bool => $machineId !== '' && ! array_key_exists($machineId, $machineNamesById))
            ->unique()
            ->values();

        if ($missingMachineIds->isEmpty() || ! filled((string) config('services.boxipago.machine_url'))) {
            return $machineNamesById;
        }

        try {
            $response = Http::acceptJson()
                ->withHeaders(['Content-Type' => 'application/json'])
                ->withToken($token, $tokenType)
                ->timeout(config('services.boxipago.timeout'))
                ->get(config('services.boxipago.machine_url'));

            if (! $response->successful()) {
                return $machineNamesById;
            }

            $payload = $response->json();
            $payload = is_array($payload) ? $payload : [];
            $machines = collect($this->extractMachineItems($payload));

            $resolvedFromApi = $machines
                ->filter(fn (mixed $machine): bool => is_array($machine))
                ->mapWithKeys(function (array $machine): array {
                    $machineId = $this->firstFilledValue([
                        data_get($machine, 'tnMaquina'),
                        data_get($machine, 'Maquina'),
                    ]);
                    $machineName = $this->firstFilledValue([
                        data_get($machine, 'tcCodigo'),
                        data_get($machine, 'Nombre'),
                        data_get($machine, 'tcNombre'),
                    ]);

                    if ($machineId === '' || $machineName === '') {
                        return [];
                    }

                    return [$machineId => $machineName];
                })
                ->all();

            foreach ($missingMachineIds as $machineId) {
                if (isset($resolvedFromApi[$machineId])) {
                    $machineNamesById[$machineId] = $resolvedFromApi[$machineId];
                }
            }
        } catch (ConnectionException) {
            // If machine lookup API is down, keep the data as-is without blocking sales rendering.
        }

        return $machineNamesById;
    }

    private function buildSaleViewModel(array $sale, array $machineNamesById = [], ?array $selectedDetail = null): array
    {
        $details = collect($this->extractSaleDetails($sale));
        $detail = $selectedDetail;

        if ($detail === null) {
            $firstDetail = $details->first(fn (mixed $item): bool => is_array($item));
            $detail = is_array($firstDetail) ? $firstDetail : null;
        }

        $machineId = $this->extractSaleMachineFilterValue($sale);
        $machineName = $this->firstFilledValue([
            data_get($machineNamesById, $machineId),
            data_get($sale, 'taPedido.tcCodigoMaquina'),
            data_get($sale, 'taPedido.tcMaquina'),
            data_get($sale, 'taMaquina.tcCodigo'),
            data_get($sale, 'taMaquina.tcNombre'),
            data_get($sale, 'taMaquina.Nombre'),
            data_get($sale, 'taPedido.toMaquina.tcCodigo'),
            data_get($sale, 'taPedido.toMaquina.tcNombre'),
            data_get($sale, 'tcCodigoMaquina'),
            data_get($sale, 'tcMaquina'),
        ]);

        if ($machineName === '') {
            Log::notice('ERP venta sin nombre de maquina', [
                'tnPedido' => $this->firstFilledValue([data_get($sale, 'taPedido.tnPedido'), data_get($sale, 'tnPedido')]),
                'tnVenta' => $this->firstFilledValue([data_get($sale, 'taVenta.tnVenta'), data_get($sale, 'tnVenta')]),
                'tnMaquina' => $machineId,
                'taPedido' => data_get($sale, 'taPedido'),
                'top_keys' => array_keys($sale),
            ]);
        }

        return [
            'summary' => [
                'tnPedido' => $this->firstFilledValue([data_get($sale, 'taPedido.tnPedido'), data_get($sale, 'tnPedido')]),
                'tnVenta' => $this->firstFilledValue([data_get($sale, 'taVenta.tnVenta'), data_get($sale, 'tnVenta')]),
                'tcMaquina' => $this->firstFilledValue([
                    $machineName,
                    $machineId,
                ]),
                'tcProducto' => $this->firstFilledValue([
                    data_get($detail, 'tcProducto'),
                    data_get($detail, 'tcNombreProducto'),
                ]),
                'tcCodigoCelda' => $this->firstFilledValue([
                    data_get($detail, 'tcCodigoCelda'),
                    data_get($detail, 'tnCelda'),
                ]),
                'tnCantidad' => $this->firstFilledValue([
                    data_get($detail, 'tnCantidad'),
                ]),
                'tnPrecioTotal' => $this->firstFilledValue([
                    data_get($detail, 'tnPrecioTotal'),
                    data_get($sale, 'taVenta.tnMontoTotal'),
                    data_get($sale, 'taPedido.tnMontoTotal'),
                    data_get($sale, 'taPago.tnMontoTotal'),
                    data_get($sale, 'tnMontoTotal'),
                ]),
                'tcEstado' => $this->resolveSaleStatus($sale),
                'ltFechaCreacion' => $this->firstFilledValue([
                    data_get($sale, 'taVenta.ltFechaCreacion'),
                    data_get($sale, 'taPedido.ltFechaCreacion'),
                    data_get($sale, 'ltFechaCreacion'),
                ]),
            ],
            'details' => [],
            'raw' => array_merge($sale, [
                'taPedidoDetalle' => $details->all(),
            ]),
        ];
    }
    private function extractSaleDetails(array $sale): array
    {
        $rawDetails = data_get($sale, 'taPedidoDetalle', data_get($sale, 'toPedidoDetalles', data_get($sale, 'detalles', [])));

        if (! is_array($rawDetails) || $rawDetails === []) {
            return [];
        }

        if ($this->isListArray($rawDetails)) {
            return array_values(array_filter($rawDetails, fn (mixed $item): bool => is_array($item)));
        }

        return [array_filter($rawDetails, fn (mixed $item): bool => true)];
    }

    private function resolveSaleStatus(array $sale): string
    {
        $status = $this->firstFilledValue([
            data_get($sale, 'taPago.tcEstado'),
            data_get($sale, 'taPedido.tcEstado'),
            data_get($sale, 'taVenta.tcEstado'),
            data_get($sale, 'tcEstado'),
        ]);

        if ($status !== '') {
            return $status;
        }

        $numericStatus = $this->firstFilledValue([
            data_get($sale, 'taPago.tnEstado'),
            data_get($sale, 'taPedido.tnEstado'),
            data_get($sale, 'taVenta.tnEstado'),
            data_get($sale, 'tnEstado'),
        ]);

        if ($numericStatus === '' || ! is_numeric($numericStatus)) {
            return '';
        }

        return match ((int) $numericStatus) {
            2 => 'PAGADO',
            1 => 'PENDIENTE',
            default => '',
        };
    }

    private function unauthorizedSalesData(Request $request): array
    {
        return [
            'columns' => self::SALES_DEFAULT_COLUMNS,
            'paginator' => new LengthAwarePaginator([], 0, $salesPerPage, 1, [
                'path' => $request->url(),
                'query' => $request->except('page'),
            ]),
            'meta' => [
                'message' => null,
                'total' => 0,
                'filtered_total' => 0,
                'filters' => [
                    'tnMaquina' => '',
                    'tnProducto' => '',
                    'fechaDesde' => '',
                    'fechaHasta' => '',
                ],
                'per_page_options' => array_map('strval', self::SALES_PER_PAGE_OPTIONS),
                'filter_options' => ['maquinas' => [], 'productos' => []],
            ],
            'error' => 'La sesion expiro. Vuelve a iniciar sesion.',
            'unauthorized' => true,
        ];
    }

    private function disabledSalesData(Request $request, ?string $message = null): array
    {
        return [
            'columns' => self::SALES_DEFAULT_COLUMNS,
            'paginator' => new LengthAwarePaginator([], 0, $salesPerPage, 1, [
                'path' => $request->url(),
                'query' => $request->except('page'),
            ]),
            'meta' => [
                'message' => null,
                'total' => 0,
                'filtered_total' => 0,
                'filters' => [
                    'tnMaquina' => '',
                    'tnProducto' => '',
                    'fechaDesde' => '',
                    'fechaHasta' => '',
                ],
                'per_page_options' => array_map('strval', self::SALES_PER_PAGE_OPTIONS),
                'filter_options' => ['maquinas' => [], 'productos' => []],
            ],
            'error' => $message ?? 'Modulo de ventas en migracion. Endpoint legacy deshabilitado temporalmente.',
            'unauthorized' => false,
        ];
    }

    private function extractMachineItems(array $payload): array
    {
        $candidates = [
            data_get($payload, 'values.maquinas'),
            data_get($payload, 'laMaquinas'),
            data_get($payload, 'maquinas'),
            data_get($payload, 'data.maquinas'),
            data_get($payload, 'data.items'),
            data_get($payload, 'items'),
            data_get($payload, 'results'),
            data_get($payload, 'data'),
            $payload,
        ];
        foreach ($candidates as $candidate) {
            if (! is_array($candidate) || $candidate === []) {
                continue;
            }
            if ($this->isListArray($candidate)) {
                $items = array_values(array_filter($candidate, fn (mixed $item): bool => is_array($item)));
                if ($items !== []) {
                    return $items;
                }
                continue;
            }
            if ($this->looksLikeMachine($candidate)) {
                return [$candidate];
            }
        }
        return [];
    }
    private function looksLikeMachine(array $candidate): bool
    {
        foreach ([
            'tnMaquina', 'tnEmpresa', 'tcCodigo', 'tcLocacion', 'tnEstado', 'tnTienePin', 'ltFechaCreacion',
            'Maquina', 'Nombre', 'Estado', 'Ubicacion', 'UbicacionTexto', 'UltimaConexion',
        ] as $key) {
            if (array_key_exists($key, $candidate)) {
                return true;
            }
        }
        return false;
    }
    private function extractPlanogramItems(array $payload): Collection
    {
        $planogram = data_get($payload, 'toPlanograma')
            ?? data_get($payload, 'values.toPlanograma')
            ?? data_get($payload, 'values.planograma')
            ?? null;

        if (is_array($planogram) && $planogram !== []) {
            $resolvedCells = $this->firstArrayValue([
                data_get($payload, 'laCeldas'),
                data_get($payload, 'celdas'),
                data_get($payload, 'values.laCeldas'),
                data_get($payload, 'values.celdas'),
                data_get($payload, 'values.laCeldasProducto'),
            ]);

            $planogram['laCeldas'] = $resolvedCells;
            $planogram['tnTotalCeldas'] = data_get($payload, 'tnTotalCeldas', data_get($payload, 'values.tnTotalCeldas')); 
            $planogram['tnMaquina'] = $this->firstFilledValue([
                data_get($planogram, 'tnMaquina'),
                data_get($payload, 'tnMaquina'),
                data_get($payload, 'values.tnMaquina'),
            ]);
            $planogram['tcMensaje'] = data_get($payload, 'tcMensaje', data_get($payload, 'message'));

            return collect([$planogram]);
        }

        $candidates = [
            data_get($payload, 'laPlanogramas'),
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
            data_get($planogram, 'tcNombre'),
            data_get($planogram, 'Nombre'),
            data_get($planogram, 'nombre'),
            data_get($planogram, 'Descripcion'),
            data_get($planogram, 'descripcion'),
            data_get($planogram, 'Planograma'),
            data_get($planogram, 'planograma'),
        ]);

        $version = $this->firstFilledValue([
            data_get($planogram, 'tcNombreVersion'),
            data_get($planogram, 'tcVersion'),
            data_get($planogram, 'Version'),
            data_get($planogram, 'version'),
        ]);

        $identifier = $this->firstFilledValue([
            data_get($planogram, 'tnPlanograma'),
            data_get($planogram, 'Id'),
            data_get($planogram, 'ID'),
            data_get($planogram, 'id'),
            data_get($planogram, 'Planograma'),
            data_get($planogram, 'planograma'),
            data_get($planogram, 'tcPlanograma'),
        ]);

        $machine = $this->firstFilledValue([
            data_get($planogram, 'tnMaquina'),
            data_get($planogram, 'taMaquina.tnMaquina'),
            data_get($planogram, 'Maquina'),
            data_get($planogram, 'maquina'),
            data_get($planogram, 'machine_id'),
            data_get($planogram, 'MachineId'),
        ]);

        return [
            'title' => $version !== '' ? $version : ($name !== '' ? $name : ('Planograma '.($identifier !== '' ? $identifier : (string) $machineId))),
            'version' => $version,
            'identifier' => $identifier,
            'machine_id' => $machine !== '' ? $machine : (string) $machineId,
            'is_active' => $this->isTruthyPlanogramValue(
                data_get($planogram, 'lbEstado')
                    ?? data_get($planogram, 'Activo')
                    ?? data_get($planogram, 'activo')
                    ?? data_get($planogram, 'Estado')
                    ?? data_get($planogram, 'estado')
                    ?? data_get($planogram, 'is_active')
                    ?? data_get($planogram, 'active')
            ),
            'layout' => $this->buildPlanogramLayout($planogram, $name !== '' ? $name : $version, $identifier),
            'media' => $this->buildPlanogramMedia($planogram),
            'raw' => $planogram,
        ];
    }


    private function buildPlanogramMedia(array $planogram): array
    {
        $background = $this->firstFilledValue([
            data_get($planogram, 'tcImagenFondo'),
            data_get($planogram, 'tcFondo'),
            data_get($planogram, 'background_image'),
            data_get($planogram, 'toPlanograma.tcImagenFondo'),
        ]);

        $promoImages = $this->extractPlanogramPromoImages($planogram);

        return [
            'background_image' => $background,
            'promo_images' => $promoImages,
        ];
    }

    private function extractPlanogramPromoImages(array $planogram): array
    {
        $candidates = [
            data_get($planogram, 'laImagenesPromocionales'),
            data_get($planogram, 'taImagenesPromocionales'),
            data_get($planogram, 'imagenesPromocionales'),
            data_get($planogram, 'promo_images'),
            data_get($planogram, 'media.promo_images'),
        ];

        $images = collect();

        foreach ($candidates as $candidate) {
            if (is_array($candidate)) {
                if ($this->isListArray($candidate)) {
                    foreach ($candidate as $item) {
                        if (is_string($item) && trim($item) !== '') {
                            $images->push(trim($item));
                            continue;
                        }

                        if (is_array($item)) {
                            $url = $this->firstFilledValue([
                                data_get($item, 'tcImagen'),
                                data_get($item, 'tcUrl'),
                                data_get($item, 'url'),
                                data_get($item, 'imagen'),
                            ]);

                            if ($url !== '') {
                                $images->push($url);
                            }
                        }
                    }
                }

                continue;
            }

            if (is_string($candidate) && trim($candidate) !== '') {
                $parts = array_filter(array_map('trim', explode(',', $candidate)));
                foreach ($parts as $part) {
                    $images->push($part);
                }
            }
        }

        return $images
            ->filter(fn (mixed $url): bool => is_string($url) && trim((string) $url) !== '')
            ->unique()
            ->values()
            ->all();
    }
    private function buildPlanogramLayout(array $planogram, string $name, string $identifier): array
    {
        [$columns, $rows] = $this->resolvePlanogramDimensions($planogram, $name, $identifier);
        $rowsIndex = range(1, $rows);
        $columnsIndex = range(1, $columns);

        $cells = collect($this->extractPlanogramCells($planogram))
            ->filter(fn (mixed $cell): bool => is_array($cell))
            ->values();

        $cellsByPosition = $cells->keyBy(fn (array $cell): string => (string) ($this->firstPositiveInteger([
            data_get($cell, 'tnFilaLogica'),
            data_get($cell, 'tnFila'),
            data_get($cell, 'Fila'),
            data_get($cell, 'row'),
        ]) ?? 0).'-'.(string) ($this->firstPositiveInteger([
            data_get($cell, 'tnColumnaLogica'),
            data_get($cell, 'tnColumna'),
            data_get($cell, 'Columna'),
            data_get($cell, 'column'),
        ]) ?? 0));

        return [
            'rows' => $rows,
            'columns' => $columns,
            'slots' => collect($rowsIndex)->flatMap(fn (int $row): array => collect($columnsIndex)->map(function (int $column) use ($row, $columns, $cells, $cellsByPosition): array {
                $positionKey = $row.'-'.$column;
                $cell = $cellsByPosition->get($positionKey, []);

                if (! is_array($cell) || $cell === []) {
                    $linearIndex = (($row - 1) * max($columns, 1)) + ($column - 1);
                    $cell = is_array($cells->get($linearIndex)) ? $cells->get($linearIndex) : [];
                }

                $generalCode = $this->firstFilledValue([
                    data_get($cell, 'tcCodigoCelda'),
                    data_get($cell, 'tcCodigo'),
                    data_get($cell, 'tnCelda'),
                    data_get($cell, 'tcCodigoFisico'),
                    data_get($cell, 'CodigoFisico'),
                ]);

                $planogramCode = $this->firstFilledValue([
                    data_get($cell, 'tcCodigo'),
                    data_get($cell, 'tcCodigoComercial'),
                    data_get($cell, 'tcEtiquetaLogica'),
                    data_get($cell, 'tcCodigoPlanograma'),
                    data_get($cell, 'CodigoComercial'),
                ]);

                $displayCode = $this->firstFilledValue([
                    $planogramCode,
                    $generalCode,
                    data_get($cell, 'tnPlanogramaCelda'),
                ]);

                $productId = $this->firstFilledValue([
                    data_get($cell, 'tnProducto'),
                    data_get($cell, 'taProducto.tnProducto'),
                    data_get($cell, 'toProducto.tnProducto'),
                    data_get($cell, 'toInventario.tnProducto'),
                    data_get($cell, 'toInventario.toProducto.tnProducto'),
                    data_get($cell, 'producto.tnProducto'),
                    data_get($cell, 'Producto'),
                ]);

                $productName = $this->firstFilledValue([
                    data_get($cell, 'tcProducto'),
                    data_get($cell, 'tcNombreProducto'),
                    data_get($cell, 'taProducto.tcNombre'),
                    data_get($cell, 'toProducto.tcNombre'),
                    data_get($cell, 'toInventario.tcProductoNombre'),
                    data_get($cell, 'toInventario.toProducto.tcNombre'),
                    data_get($cell, 'producto.tcNombre'),
                    data_get($cell, 'NombreProducto'),
                ]);

                $productPrice = $this->firstFilledValue([
                    data_get($cell, 'tnPrecioProducto'),
                    data_get($cell, 'tnPrecioUnitario'),
                    data_get($cell, 'taProducto.tnPrecio'),
                    data_get($cell, 'toProducto.tnPrecio'),
                    data_get($cell, 'toInventario.tnProductoPrecio'),
                    data_get($cell, 'toInventario.toProducto.tnPrecio'),
                    data_get($cell, 'producto.tnPrecio'),
                    data_get($cell, 'tnPrecio'),
                ]);

                $productImage = $this->firstFilledValue([
                    data_get($cell, 'tcImagenProducto'),
                    data_get($cell, 'taProducto.tcImagenUrlPrincipal'),
                    data_get($cell, 'taProducto.tcImagen'),
                    data_get($cell, 'toProducto.tcImagen'),
                    data_get($cell, 'toInventario.tcImagenProducto'),
                    data_get($cell, 'toInventario.toProducto.tcImagen'),
                    data_get($cell, 'producto.tcImagen'),
                    data_get($cell, 'tcImagen'),
                ]);

                $stockQuantity = max((int) $this->firstFilledValue([
                    data_get($cell, 'tnStock'),
                    data_get($cell, 'tnStockActual'),
                    data_get($cell, 'tnCantidadStock'),
                    data_get($cell, 'taInventario.tnCantidad'),
                    data_get($cell, 'toInventario.tnCantidad'),
                    data_get($cell, 'tnCantidad'),
                    0,
                ]), 0);

                return [
                    'row' => $row,
                    'column' => $column,
                    'label' => $displayCode !== '' ? $displayCode : ($row.'-'.$column),
                    'cell_id' => $this->firstFilledValue([
                        data_get($cell, 'tnPlanogramaCelda'),
                        data_get($cell, 'PlanogramaCelda'),
                        data_get($cell, 'planograma_celda'),
                    ]),
                    'enabled' => $this->isTruthyPlanogramValue(
                        data_get($cell, 'tnEsActiva') ?? data_get($cell, 'lbEstado')
                    ),
                    'capacity_grams' => data_get($cell, 'tnCapacidadMaxGramos') ?? data_get($cell, 'tnCapacidad') ?? 0,
                    'physical_code' => $generalCode,
                    'commercial_code' => $planogramCode,
                    'general_code' => (string) $this->firstFilledValue([
                        data_get($cell, 'tnCelda'),
                        $generalCode,
                    ]),
                    'planogram_code' => $planogramCode,
                    'product_id' => $productId,
                    'product_name' => $productName,
                    'product_price' => $productPrice,
                    'product_image' => $productImage,
                    'stock_quantity' => $stockQuantity,
                    'tnProducto' => $productId,
                    'tcNombre' => $productName,
                    'tnPrecio' => $productPrice,
                    'tcImagen' => $productImage,
                ];
            })->all())->all(),
            'summary' => sprintf('%d filas x %d columnas', $rows, $columns),
        ];
    }
    private function extractPlanogramCells(array $planogram): array
    {
        $candidates = [
            data_get($planogram, 'laCeldas'),
            data_get($planogram, 'taCeldas'),
            data_get($planogram, 'celdas'),
            data_get($planogram, 'cells'),
            data_get($planogram, 'toCeldas'),
            data_get($planogram, 'values.laCeldas'),
            data_get($planogram, 'laCeldasProducto'),
            data_get($planogram, 'values.laCeldasProducto'),
            data_get($planogram, 'taPlanogramaCeldas'),
            data_get($planogram, 'values.taPlanogramaCeldas'),
            data_get($planogram, 'values.celdas'),
        ];

        foreach ($candidates as $candidate) {
            if (is_array($candidate) && $this->isListArray($candidate)) {
                return array_values(array_filter($candidate, fn (mixed $item): bool => is_array($item)));
            }
        }

        return [];
    }
    private function resolvePlanogramDimensions(array $planogram, string $name, string $identifier): array
    {
        $columns = $this->firstPositiveInteger([
            data_get($planogram, 'tnColumnas'), data_get($planogram, 'Columnas'), data_get($planogram, 'columnas'),
            data_get($planogram, 'Cols'), data_get($planogram, 'cols'), data_get($planogram, 'tnCols'),
            data_get($planogram, 'toPlanograma.tnColumnas'), data_get($planogram, 'toPlanograma.Columnas'),
            data_get($planogram, 'layout.columnas'), data_get($planogram, 'layout.columns'),
        ]);

        $rows = $this->firstPositiveInteger([
            data_get($planogram, 'tnFilas'), data_get($planogram, 'Filas'), data_get($planogram, 'filas'),
            data_get($planogram, 'Rows'), data_get($planogram, 'rows'), data_get($planogram, 'tnRows'),
            data_get($planogram, 'toPlanograma.tnFilas'), data_get($planogram, 'toPlanograma.Filas'),
            data_get($planogram, 'layout.filas'), data_get($planogram, 'layout.rows'),
        ]);

        $cells = $this->extractPlanogramCells($planogram);

        if (($columns === null || $rows === null) && $cells !== []) {
            $maxRow = 0;
            $maxColumn = 0;

            foreach ($cells as $cell) {
                if (! is_array($cell)) {
                    continue;
                }

                $row = $this->firstPositiveInteger([
                    data_get($cell, 'tnFilaLogica'),
                    data_get($cell, 'tnFila'),
                    data_get($cell, 'Fila'),
                    data_get($cell, 'row'),
                ]) ?? 0;

                $column = $this->firstPositiveInteger([
                    data_get($cell, 'tnColumnaLogica'),
                    data_get($cell, 'tnColumna'),
                    data_get($cell, 'Columna'),
                    data_get($cell, 'column'),
                ]) ?? 0;

                if ($row > $maxRow) {
                    $maxRow = $row;
                }

                if ($column > $maxColumn) {
                    $maxColumn = $column;
                }
            }

            $rows ??= $maxRow > 0 ? $maxRow : null;
            $columns ??= $maxColumn > 0 ? $maxColumn : null;
        }

        if (($columns === null || $rows === null) && preg_match('/(\d{1,2})\s*[xX]\s*(\d{1,2})/', $name.' '.$identifier, $matches) === 1) {
            $columns ??= (int) $matches[1];
            $rows ??= (int) $matches[2];
        }

        return [max($columns ?? 0, 0), max($rows ?? 0, 0)];
    }
    private function extractPlanogramCellProductItems(array $payload): Collection
    {
        $results = collect();

        $walker = function (mixed $value) use (&$walker, &$results): void {
            if (! is_array($value) || $value === []) {
                return;
            }

            if ($this->isListArray($value)) {
                foreach ($value as $item) {
                    $walker($item);
                }

                return;
            }

            if ($this->isPlanogramCellProductCandidate($value)) {
                $results->push($value);
            }

            foreach ($value as $nested) {
                if (is_array($nested)) {
                    $walker($nested);
                }
            }
        };

        $walker($payload);

        return $results->filter(fn (mixed $item): bool => is_array($item))->values();
    }

    private function isPlanogramCellProductCandidate(array $item): bool
    {
        if ($this->firstFilledValue([
            data_get($item, 'tnPlanogramaCelda'), data_get($item, 'PlanogramaCelda'),
            data_get($item, 'tcCodigoComercial'), data_get($item, 'tcEtiquetaLogica'),
            data_get($item, 'CodigoComercial'),
        ]) !== '') {
            return true;
        }

        return $this->firstPositiveInteger([
            data_get($item, 'tnFilaLogica'),
            data_get($item, 'tnFila'),
            data_get($item, 'Fila'),
        ]) !== null
            && $this->firstPositiveInteger([
                data_get($item, 'tnColumnaLogica'),
                data_get($item, 'tnColumna'),
                data_get($item, 'Columna'),
            ]) !== null;
    }

    private function normalizePlanogramLabel(string $value): string
    {
        return strtoupper(str_replace(' ', '', trim($value)));
    }

    private function formatPlanogramSlotLabel(int $row, int $column): string
    {
        return chr(65 + (($row - 1) % 26)).$column;
    }
    private function responseRequiresReauthentication($response): bool
    {
        return in_array($response->status(), [401, 403], true);
    }
    private function unauthorizedMachinesData(Request $request): array
    {
        return [
            'columns' => self::MACHINE_DEFAULT_COLUMNS,
            'paginator' => new LengthAwarePaginator([], 0, self::MACHINES_PER_PAGE, 1, [
                'path' => $request->url(),
                'query' => $request->except('page'),
            ]),
            'meta' => ['company' => null, 'message' => null, 'total' => 0],
            'error' => 'La sesion expiro. Vuelve a iniciar sesion.',
            'unauthorized' => true,
        ];
    }

    private function unauthorizedPlanogramData(Request $request, ?int $selectedMachineId = null): array
    {
        return [
            'machine_id' => $selectedMachineId ?? max($request->integer('machine', 1), 1),
            'selected_planogram_id' => '',
            'items' => collect(),
            'machine_options' => collect(),
            'planogram_options' => collect(),
            'meta' => ['raw' => [], 'active_count' => 0, 'total' => 0],
            'error' => 'La sesion expiro. Vuelve a iniciar sesion.',
            'unauthorized' => true,
        ];
    }

    private function buildMachineViewModel(array $machine): array
    {
        $location = $this->stringifyBackendValue(data_get($machine, 'Ubicacion'));
        [$latitude, $longitude] = $this->extractMachineCoordinates($location);
        $summary = [
            'machine_id' => $this->firstFilledValue([
                data_get($machine, 'tnMaquina'),
                data_get($machine, 'Maquina'),
                data_get($machine, 'id'),
                data_get($machine, 'ID'),
            ]),
            'company_id' => $this->firstFilledValue([
                data_get($machine, 'tnEmpresa'),
                data_get($machine, 'empresa'),
            ]),
            'machine_code' => $this->firstFilledValue([
                data_get($machine, 'tcCodigo'),
                data_get($machine, 'codigo'),
                data_get($machine, 'Nombre'),
            ]),
            'machine_location' => $this->firstFilledValue([
                data_get($machine, 'tcLocacion'),
                data_get($machine, 'locacion'),
                data_get($machine, 'UbicacionTexto'),
            ]),
            'machine_status' => $this->mapMachineStatus($this->firstFilledValue([
                data_get($machine, 'tnEstado'),
                data_get($machine, 'Estado'),
                data_get($machine, 'lbEstado'),
                data_get($machine, 'estado'),
            ])),
            'has_pin' => $this->mapMachinePin($this->firstFilledValue([
                data_get($machine, 'tnTienePin'),
                data_get($machine, 'tiene_pin'),
            ])),
            'created_at' => $this->firstFilledValue([
                data_get($machine, 'ltFechaCreacion'),
                data_get($machine, 'fecha_creacion'),
                data_get($machine, 'created_at'),
            ]),
        ];

        return [
            'summary' => $summary,
            'details' => $this->normalizeMachineDetails($machine),
            'map' => [
                'location' => $location,
                'embed_url' => $this->buildOpenStreetMapEmbedUrl($latitude, $longitude),
                'external_url' => $this->buildExternalMapUrl($latitude, $longitude),
            ],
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
                'value' => $key === 'Estado'
                    ? $this->mapMachineStatus($value)
                    : $this->stringifyBackendValue($value),
            ];
        }

        return $details;
    }

    private function detailLabel(string $key): string
    {
        return match ($key) {
            'Maquina' => 'ID MAQUINA',
            'Nombre' => 'NOMBRE',
            'TipoMaquina', 'tnTipoMaquina', 'tipo_maquina' => 'TIPO MAQUINA',
            'Estado' => 'ESTADO',
            'UbicacionTexto' => 'UBICACION',
            'Ubicacion' => 'UBICACION GPS',
            'UltimaConexion' => 'ULTIMA CONEXION',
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

    private function mapMachinePin(mixed $value): string
    {
        return match ((string) $value) {
            '1' => 'Si',
            '0' => 'No',
            default => $this->stringifyBackendValue($value),
        };
    }

    private function extractMachineCoordinates(string $location): array
    {
        if ($location === '' || preg_match('/^\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*$/', $location, $matches) !== 1) {
            return ['', ''];
        }

        return [$matches[1], $matches[2]];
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
            'marker' => $lat.','.$lon,
        ]);

        return 'https://www.openstreetmap.org/export/embed.html?'.$query;
    }

    private function buildExternalMapUrl(string $latitude, string $longitude): ?string
    {
        if ($latitude === '' || $longitude === '' || ! is_numeric($latitude) || ! is_numeric($longitude)) {
            return null;
        }

        return 'https://www.openstreetmap.org/?mlat='
            .rawurlencode($latitude)
            .'&mlon='
            .rawurlencode($longitude)
            .'#map=17/'
            .rawurlencode($latitude)
            .'/'.rawurlencode($longitude);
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


    private function firstArrayValue(array $candidates): array
    {
        foreach ($candidates as $candidate) {
            if (is_array($candidate) && $candidate !== []) {
                return $candidate;
            }
        }

        return [];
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

    private function firstPositiveInteger(array $candidates): ?int
    {
        foreach ($candidates as $candidate) {
            if (is_numeric($candidate) && (int) $candidate > 0) {
                return (int) $candidate;
            }
        }

        return null;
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
    private function disabledMachinesData(Request $request, ?string $message = null): array
    {
        return [
            'columns' => self::MACHINE_DEFAULT_COLUMNS,
            'paginator' => new LengthAwarePaginator([], 0, self::MACHINES_PER_PAGE, 1, [
                'path' => $request->url(),
                'query' => $request->except('page'),
            ]),
            'meta' => ['company' => null, 'message' => null, 'total' => 0],
            'error' => $message ?? 'Modulo de maquinas en migracion. Endpoint legacy deshabilitado temporalmente.',
            'unauthorized' => false,
        ];
    }
    private function disabledPlanogramData(Request $request, ?string $message = null): array
    {
        return [
            'machine_id' => max($request->integer('machine', 1), 1),
            'selected_planogram_id' => '',
            'items' => collect(),
            'machine_options' => collect(),
            'planogram_options' => collect(),
            'meta' => ['raw' => [], 'active_count' => 0, 'total' => 0],
            'error' => $message ?? 'Modulo de planograma en migracion. Endpoint legacy deshabilitado temporalmente.',
            'unauthorized' => false,
        ];
    }
    private function isEndpointEnabled(string $endpoint): bool
    {
        return (bool) config('services.boxipago.endpoints.'.$endpoint, false);
    }
}











