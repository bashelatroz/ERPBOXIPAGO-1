<?php

namespace App\Services\Boxipago;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

class ProductService
{
    private const PRODUCTS_PER_PAGE = 8;

    private const TABLE_COLUMNS = [
        'tnProducto' => 'PRODUCTO',
        'tnEmpresa' => 'EMPRESA',
        'tcCodigo' => 'CODIGO',
        'tcImagen' => 'IMAGEN',
        'tcNombre' => 'NOMBRE',
        'tnPrecio' => 'PRECIO',
        'tcDetalle' => 'DETALLE',
        'tnEstado' => 'ESTADO',
        'ltFechaCreacion' => 'FECHA CREACION',
    ];

    public function getProductsData(array $sessionData, int $page, string $path, array $query = []): array
    {
        if (! $this->isProductsEndpointEnabled()) {
            return $this->disabledProductsResult($page, $path, $query, 'Modulo de productos deshabilitado temporalmente.');
        }

        if (! filled((string) config('services.boxipago.product_url'))) {
            return $this->disabledProductsResult($page, $path, $query, 'No se configuro la URL de productos del backend.');
        }

        $payload = [];
        $products = collect();
        $error = null;
        $totalProducts = 0;
        $token = data_get($sessionData, 'token');
        $tokenType = data_get($sessionData, 'token_type', 'Bearer');

        if (! filled($token)) {
            $error = 'No hay un token activo para consultar los productos.';
        } else {
            try {
                $response = Http::acceptJson()
                    ->withHeaders(['Content-Type' => 'application/json'])
                    ->withToken($token, filled($tokenType) ? $tokenType : 'Bearer')
                    ->timeout(config('services.boxipago.timeout'))
                    ->get(config('services.boxipago.product_url'));

                if ($response->successful()) {
                    $payload = $this->normalizePayload($response);
                    $products = $this->extractProductItems($payload)
                        ->filter(fn (mixed $product): bool => is_array($product))
                        ->map(fn (array $product): array => $this->buildProductViewModel($product))
                        ->values();

                    $totalProducts = (int) data_get(
                        $payload,
                        'values.total',
                        data_get($payload, 'tnTotal', data_get($payload, 'total', $products->count())),
                    );
                } elseif ($this->isUnauthorized($response)) {
                    return $this->unauthorizedProductsResult($page, $path, $query);
                } else {
                    $error = $this->extractResponseMessage(
                        $response,
                        'No se pudo obtener el listado de productos desde BOXIPAGO.',
                    );
                }
            } catch (ConnectionException) {
                $error = 'No se pudo conectar con la API de productos de BOXIPAGO.';
            }
        }

        if ($totalProducts === 0) {
            $totalProducts = $products->count();
        }

        $lastPage = max((int) ceil(max($products->count(), 1) / self::PRODUCTS_PER_PAGE), 1);
        $currentPage = min(max($page, 1), $lastPage);

        $paginator = new LengthAwarePaginator(
            $products->forPage($currentPage, self::PRODUCTS_PER_PAGE)->values(),
            $products->count(),
            self::PRODUCTS_PER_PAGE,
            $currentPage,
            [
                'path' => $path,
                'query' => $query,
            ],
        );

        return [
            'columns' => self::TABLE_COLUMNS,
            'paginator' => $paginator,
            'all_items' => $products->values(),
            'meta' => [
                'company' => data_get($payload, 'values.productos.0.tnEmpresa', data_get($payload, 'tnEmpresa')),
                'message' => data_get($payload, 'message', data_get($payload, 'tcMensaje')),
                'total' => $totalProducts,
            ],
            'error' => $error,
            'unauthorized' => false,
        ];
    }

    public function createProduct(array $sessionData, array $payload): array
    {
        return [
            'success' => false,
            'message' => 'Registro de productos temporalmente deshabilitado en frontend hasta definir el endpoint oficial de alta.',
            'unauthorized' => false,
        ];
    }

    private function buildProductViewModel(array $product): array
    {
        return [
            'summary' => [
                'tnProducto' => $this->firstFilledValue([
                    data_get($product, 'tnProducto'),
                    data_get($product, 'Producto'),
                    data_get($product, 'producto'),
                    data_get($product, 'id'),
                    data_get($product, 'ID'),
                ]),
                'tnEmpresa' => $this->firstFilledValue([
                    data_get($product, 'tnEmpresa'),
                    data_get($product, 'empresa'),
                ]),
                'tcCodigo' => $this->firstFilledValue([
                    data_get($product, 'tcCodigo'),
                    data_get($product, 'codigo'),
                ]),
                'tcImagen' => $this->resolveProductImageUrl($product) ?? '',
                'tcNombre' => $this->firstFilledValue([
                    data_get($product, 'tcNombre'),
                    data_get($product, 'Nombre'),
                    data_get($product, 'nombre'),
                ]),
                'tnPrecio' => $this->firstFilledValue([
                    data_get($product, 'tnPrecio'),
                    data_get($product, 'Precio'),
                    data_get($product, 'precio'),
                ]),
                'tcDetalle' => $this->firstFilledValue([
                    data_get($product, 'tcDetalle'),
                    data_get($product, 'Detalle'),
                    data_get($product, 'detalle'),
                ]),
                'tnEstado' => $this->mapProductStatus($this->firstFilledValue([
                    data_get($product, 'tnEstado'),
                    data_get($product, 'lbEstado'),
                    data_get($product, 'Estado'),
                    data_get($product, 'estado'),
                ])),
                'ltFechaCreacion' => $this->firstFilledValue([
                    data_get($product, 'ltFechaCreacion'),
                    data_get($product, 'ltFechaCreacion'),
                ]),
            ],
            'details' => $this->normalizeProductDetails($product),
            'media' => [
                'image_url' => $this->resolveProductImageUrl($product),
            ],
        ];
    }

    private function extractProductItems(array $payload): Collection
    {
        $candidates = [
            data_get($payload, 'values.productos'),
            data_get($payload, 'laProductos'),
            data_get($payload, 'productos'),
            data_get($payload, 'data.productos'),
            data_get($payload, 'data.items'),
            data_get($payload, 'items'),
            data_get($payload, 'results'),
            data_get($payload, 'data'),
            $payload,
        ];

        foreach ($candidates as $candidate) {
            if (is_array($candidate) && $this->isListArray($candidate)) {
                return collect($candidate)->filter(fn (mixed $item): bool => is_array($item));
            }
        }

        return collect();
    }

    private function resolveProductImageUrl(array $product): ?string
    {
        $candidate = $this->firstFilledValue([
            data_get($product, 'tcImagenUrlPrincipal'),
            data_get($product, 'tcImagenPrincipal'),
            data_get($product, 'taProducto.tcImagenUrlPrincipal'),
            data_get($product, 'toProducto.tcImagenUrlPrincipal'),
            data_get($product, 'tcImagen'),
            data_get($product, 'Imagen'),
            data_get($product, 'imagen'),
            data_get($product, 'url_imagen'),
            data_get($product, 'urlImagen'),
            data_get($product, 'image'),
        ]);

        if ($candidate === '') {
            return null;
        }

        if (filter_var($candidate, FILTER_VALIDATE_URL)) {
            return $candidate;
        }

        $parts = parse_url((string) config('services.boxipago.product_url'));
        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'] ?? null;
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';

        if ($host === null) {
            return $candidate;
        }

        $origin = $scheme.'://'.$host.$port;

        return str_starts_with($candidate, '/')
            ? $origin.$candidate
            : $origin.'/'.ltrim($candidate, '/');
    }

    private function normalizeProductDetails(array $product): array
    {
        return collect($product)
            ->map(fn (mixed $value, string $key): array => [
                'key' => $this->detailLabel($key),
                'value' => $this->stringifyBackendValue($value),
            ])
            ->values()
            ->all();
    }

    private function detailLabel(string $key): string
    {
        return match ($key) {
            'tnProducto' => 'PRODUCTO',
            'tnEmpresa' => 'EMPRESA',
            'tcCodigo' => 'CODIGO',
            'tcNombre' => 'NOMBRE',
            'tnPrecio' => 'PRECIO',
            'tcDetalle' => 'DETALLE',
            'tnEstado', 'lbEstado' => 'ESTADO',
            'ltFechaCreacion' => 'FECHA CREACION',
            default => $key,
        };
    }

    private function mapProductStatus(mixed $value): string
    {
        return match ((string) $value) {
            '1' => 'Activo',
            '0' => 'Inactivo',
            default => $this->stringifyBackendValue($value),
        };
    }

    private function unauthorizedProductsResult(int $page, string $path, array $query): array
    {
        return [
            'columns' => self::TABLE_COLUMNS,
            'paginator' => new LengthAwarePaginator([], 0, self::PRODUCTS_PER_PAGE, max($page, 1), [
                'path' => $path,
                'query' => $query,
            ]),
            'all_items' => collect(),
            'meta' => [
                'company' => null,
                'message' => null,
                'total' => 0,
            ],
            'error' => 'La sesion expiro. Vuelve a iniciar sesion.',
            'unauthorized' => true,
        ];
    }

    private function isUnauthorized(Response $response): bool
    {
        return in_array($response->status(), [401, 403], true);
    }

    private function normalizePayload(Response $response): array
    {
        $payload = $response->json();

        return is_array($payload) ? $payload : [];
    }

    private function extractResponseMessage(Response $response, string $fallback): string
    {
        $payload = $this->normalizePayload($response);
        $candidates = [
            data_get($payload, 'message'),
            data_get($payload, 'tcMensaje'),
            data_get($payload, 'mensaje'),
            data_get($payload, 'error'),
        ];

        foreach ($candidates as $candidate) {
            $value = $this->stringifyBackendValue($candidate);

            if ($value !== '') {
                return $value;
            }
        }

        return $fallback;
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

    private function isListArray(array $value): bool
    {
        if ($value === []) {
            return true;
        }

        return array_keys($value) === range(0, count($value) - 1);
    }

    private function isProductsEndpointEnabled(): bool
    {
        return (bool) config('services.boxipago.endpoints.products', false);
    }

    private function disabledProductsResult(int $page, string $path, array $query, string $message): array
    {
        return [
            'columns' => self::TABLE_COLUMNS,
            'paginator' => new LengthAwarePaginator([], 0, self::PRODUCTS_PER_PAGE, max($page, 1), [
                'path' => $path,
                'query' => $query,
            ]),
            'all_items' => collect(),
            'meta' => [
                'company' => null,
                'message' => null,
                'total' => 0,
            ],
            'error' => $message,
            'unauthorized' => false,
        ];
    }
}
