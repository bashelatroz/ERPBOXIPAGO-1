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

    private const SUMMARY_COLUMNS = [
        'product_id' => 'ID PRODUCTO',
        'product_image' => 'IMAGEN',
        'product_name' => 'NOMBRE',
        'product_price' => 'PRECIO',
        'product_detail' => 'DETALLE',
        'product_unit' => 'UNIDAD',
        'product_content' => 'CONTENIDO',
        'product_status' => 'ESTADO',
    ];

    private const UNIT_LABELS = [
        1 => 'gr',
        2 => 'ml',
        3 => 'lt',
        4 => 'kg',
        5 => 'un',
    ];

    public function getProductsData(array $sessionData, int $page, string $path, array $query = []): array
    {
        if (! $this->isProductsEndpointEnabled()) {
            return $this->disabledProductsResult($page, $path, $query, 'Modulo de productos en migracion. Endpoint legacy deshabilitado temporalmente.');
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
                    ->withToken($token, filled($tokenType) ? $tokenType : 'Bearer')
                    ->timeout(config('services.boxipago.timeout'))
                    ->get(config('services.boxipago.product_url'));

                if ($response->successful()) {
                    $payload = $this->normalizePayload($response);
                    $products = $this->extractProductItems($payload)
                        ->filter(fn (array $product): bool => $this->looksLikeProduct($product))
                        ->map(fn (array $product): array => $this->buildProductViewModel($product))
                        ->values();

                    if ($products->isEmpty() && is_array(data_get($payload, 'laMaquinas')) && data_get($payload, 'laMaquinas') !== []) {
                        $error = 'La API configurada para productos esta devolviendo maquinas. Necesito el endpoint o la estructura real del listado de productos.';
                    }

                    $totalProducts = (int) data_get(
                        $payload,
                        'tnTotal',
                        data_get($payload, 'total', $products->count()),
                    );
                } elseif ($this->isUnauthorized($response)) {
                    return $this->unauthorizedProductsResult();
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
            'columns' => self::SUMMARY_COLUMNS,
            'paginator' => $paginator,
            'all_items' => $products->values(),
            'meta' => [
                'company' => data_get($payload, 'tnEmpresa'),
                'message' => data_get($payload, 'tcMensaje', data_get($payload, 'message')),
                'total' => $totalProducts,
            ],
            'error' => $error,
            'unauthorized' => false,
        ];
    }

    public function createProduct(array $sessionData, array $payload): array
    {
        if (! $this->isProductsEndpointEnabled()) {
            return $this->disabledProductActionResult('Modulo de productos en migracion. Endpoint legacy deshabilitado temporalmente.');
        }

        if (! filled((string) config('services.boxipago.product_url'))) {
            return $this->disabledProductActionResult('No se configuro la URL de productos del backend.');
        }
        $token = data_get($sessionData, 'token');
        $tokenType = data_get($sessionData, 'token_type', 'Bearer');

        if (! filled($token)) {
            return [
                'success' => false,
                'message' => 'No hay un token activo para registrar el producto.',
            ];
        }

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withToken($token, filled($tokenType) ? $tokenType : 'Bearer')
                ->timeout(config('services.boxipago.timeout'))
                ->post(config('services.boxipago.product_url'), $payload);
        } catch (ConnectionException) {
            return [
                'success' => false,
                'message' => 'No se pudo conectar con la API de productos de BOXIPAGO.',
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
                    'El backend no pudo registrar el producto.',
                ),
                'unauthorized' => false,
            ];
        }

        return [
            'success' => true,
            'message' => $this->extractResponseMessage(
                $response,
                'Producto enviado correctamente al backend.',
            ),
            'unauthorized' => false,
        ];
    }

    private function buildProductViewModel(array $product): array
    {
        $unitCode = $this->firstFilledValue([
            data_get($product, 'Unidad'),
            data_get($product, 'unidad'),
            data_get($product, 'tnUnidad'),
            data_get($product, 'unit'),
        ]);

        $content = $this->firstFilledValue([
            data_get($product, 'ContenidoUnidad'),
            data_get($product, 'contenido_unidad'),
            data_get($product, 'tnContenidoUnidad'),
            data_get($product, 'content'),
        ]);

        $imageUrl = $this->resolveProductImageUrl($product);

        return [
            'summary' => [
                'product_id' => $this->firstFilledValue([
                    data_get($product, 'Producto'),
                    data_get($product, 'producto'),
                    data_get($product, 'tnProducto'),
                    data_get($product, 'producto_id'),
                    data_get($product, 'Id'),
                    data_get($product, 'ID'),
                    data_get($product, 'id'),
                    data_get($product, 'tnId'),
                ]),
                'product_image' => $imageUrl ?? '',
                'product_name' => $this->firstFilledValue([
                    data_get($product, 'Nombre'),
                    data_get($product, 'nombre'),
                    data_get($product, 'tcNombre'),
                ]),
                'product_price' => $this->formatPrice($this->firstFilledValue([
                    data_get($product, 'Precio'),
                    data_get($product, 'precio'),
                    data_get($product, 'tnPrecio'),
                ])),
                'product_detail' => $this->firstFilledValue([
                    data_get($product, 'Detalle'),
                    data_get($product, 'detalle'),
                    data_get($product, 'tcDetalle'),
                    data_get($product, 'Descripcion'),
                    data_get($product, 'descripcion'),
                ]),
                'product_unit' => $this->formatUnit($unitCode),
                'product_content' => $this->formatContent($content, $unitCode),
                'product_status' => $this->mapProductStatus(
                    data_get($product, 'Estado')
                        ?? data_get($product, 'estado')
                        ?? data_get($product, 'lbEstado')
                        ?? data_get($product, 'activo')
                        ?? data_get($product, 'is_active')
                ),
            ],
            'details' => $this->normalizeProductDetails($product),
            'media' => [
                'image_url' => $imageUrl,
            ],
        ];
    }

    private function extractProductItems(array $payload): Collection
    {
        $candidates = [
            data_get($payload, 'laProductos'),
            data_get($payload, 'productos'),
            data_get($payload, 'data.productos'),
            data_get($payload, 'data.items'),
            data_get($payload, 'items'),
            data_get($payload, 'results'),
            data_get($payload, 'data'),
            data_get($payload, 'laMaquinas'),
            $payload,
        ];

        foreach ($candidates as $candidate) {
            if (is_array($candidate) && $this->isListArray($candidate)) {
                return collect($candidate)->filter(fn (mixed $item): bool => is_array($item));
            }
        }

        return collect();
    }

    private function looksLikeProduct(array $product): bool
    {
        $knownKeys = [
            'Producto',
            'producto',
            'tcNombre',
            'Nombre',
            'tnPrecio',
            'Precio',
            'tcDetalle',
            'Detalle',
            'tnUnidad',
            'Unidad',
            'tnContenidoUnidad',
            'ContenidoUnidad',
            'tnPesoUnitarioGramos',
            'lbEstado',
            'Imagen',
            'imagen',
            'tcImagen',
        ];

        foreach ($knownKeys as $key) {
            if (array_key_exists($key, $product)) {
                return true;
            }
        }

        return false;
    }

    private function resolveProductImageUrl(array $product): ?string
    {
        $candidate = $this->firstFilledValue([
            data_get($product, 'Imagen'),
            data_get($product, 'imagen'),
            data_get($product, 'tcImagen'),
            data_get($product, 'image'),
            data_get($product, 'Image'),
            data_get($product, 'url_imagen'),
            data_get($product, 'urlImagen'),
            data_get($product, 'rutaImagen'),
            data_get($product, 'foto'),
            data_get($product, 'Foto'),
            data_get($product, 'data.imagen'),
        ]);

        if ($candidate === '') {
            return null;
        }

        if (filter_var($candidate, FILTER_VALIDATE_URL)) {
            return $candidate;
        }

        $parts = parse_url((string) config('services.boxipago.product_url'));
        $scheme = $parts['scheme'] ?? 'http';
        $host = $parts['host'] ?? null;
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';

        if ($host === null) {
            return $candidate;
        }

        $origin = $scheme.'://'.$host.$port;

        if (str_starts_with($candidate, '/')) {
            return $origin.$candidate;
        }

        return $origin.'/'.ltrim($candidate, '/');
    }

    private function normalizeProductDetails(array $product): array
    {
        $details = [];

        foreach ($product as $key => $value) {
            $details[] = [
                'key' => $this->detailLabel((string) $key),
                'value' => $this->normalizeDetailValue((string) $key, $value, $product),
            ];
        }

        return $details;
    }

    private function detailLabel(string $key): string
    {
        return match ($key) {
            'tcNombre' => 'Nombre',
            'tnPrecio' => 'Precio',
            'tcDetalle' => 'Detalle',
            'tnUnidad' => 'Unidad',
            'tnContenidoUnidad' => 'Contenido por unidad',
            'tnPesoUnitarioGramos' => 'Peso unitario en gramos',
            'lbEstado' => 'Estado',
            'Imagen', 'imagen', 'tcImagen', 'image', 'Image', 'url_imagen', 'urlImagen', 'rutaImagen', 'foto', 'Foto' => 'Imagen',
            'created_at' => 'Creado el',
            'updated_at' => 'Actualizado en',
            default => $key,
        };
    }

    private function normalizeDetailValue(string $key, mixed $value, array $product): string
    {
        if (in_array($key, ['tnUnidad', 'Unidad', 'unidad'], true)) {
            return $this->formatUnit($this->stringifyBackendValue($value));
        }

        if (in_array($key, ['lbEstado', 'Estado', 'estado', 'activo', 'is_active'], true)) {
            return $this->mapProductStatus($value);
        }

        if (in_array($key, ['tnPrecio', 'Precio', 'precio'], true)) {
            return $this->formatPrice($this->stringifyBackendValue($value));
        }

        if (in_array($key, ['Imagen', 'imagen', 'tcImagen', 'image', 'Image', 'url_imagen', 'urlImagen', 'rutaImagen', 'foto', 'Foto'], true)) {
            return $this->resolveProductImageUrl($product) ?? $this->stringifyBackendValue($value);
        }

        return $this->stringifyBackendValue($value);
    }

    private function mapProductStatus(mixed $value): string
    {
        $normalized = strtolower(trim($this->stringifyBackendValue($value)));

        return match ($normalized) {
            '1', 'true', 'activo', 'activa', 'active', 'si', 'yes' => 'Activo',
            '0', 'false', 'inactivo', 'inactive', 'no' => 'Inactivo',
            default => $normalized === '' ? '' : $this->stringifyBackendValue($value),
        };
    }

    private function formatUnit(string $unitCode): string
    {
        if ($unitCode === '') {
            return '';
        }

        if (is_numeric($unitCode)) {
            return self::UNIT_LABELS[(int) $unitCode] ?? $unitCode;
        }

        return strtolower($unitCode);
    }

    private function formatContent(string $content, string $unitCode): string
    {
        if ($content === '') {
            return '';
        }

        $unit = $this->formatUnit($unitCode);

        return trim($content.' '.$unit);
    }

    private function formatPrice(string $value): string
    {
        if ($value === '' || ! is_numeric($value)) {
            return $value;
        }

        return number_format((float) $value, 2, '.', '');
    }

    private function unauthorizedProductsResult(): array
    {
        return [
            'columns' => self::SUMMARY_COLUMNS,
            'paginator' => new LengthAwarePaginator([], 0, self::PRODUCTS_PER_PAGE, 1),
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
            data_get($payload, 'tcMensaje'),
            data_get($payload, 'message'),
            data_get($payload, 'mensaje'),
            data_get($payload, 'error'),
            data_get($payload, 'data.message'),
            data_get($payload, 'errors'),
        ];

        foreach ($candidates as $candidate) {
            $message = $this->firstMessageFromCandidate($candidate);

            if ($message !== null) {
                return $message;
            }
        }

        return $fallback;
    }

    private function firstMessageFromCandidate(mixed $candidate): ?string
    {
        if (is_string($candidate) && trim($candidate) !== '') {
            return trim($candidate);
        }

        if (is_array($candidate)) {
            foreach ($candidate as $value) {
                $message = $this->firstMessageFromCandidate($value);

                if ($message !== null) {
                    return $message;
                }
            }
        }

        return null;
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
            'columns' => self::SUMMARY_COLUMNS,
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
    private function disabledProductActionResult(string $message): array
    {
        return [
            'success' => false,
            'message' => $message,
            'unauthorized' => false,
        ];
    }
}
