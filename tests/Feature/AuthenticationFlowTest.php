<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AuthenticationFlowTest extends TestCase
{
    public function test_guest_cannot_access_erp_sections(): void
    {
        $response = $this->get('/erp/tablero');

        $response->assertRedirect(route('login'));
    }

    public function test_expired_token_redirects_protected_route_back_to_login(): void
    {
        $response = $this->withSession([
            'boxipago' => [
                'token' => 'token-expirado',
                'token_type' => 'Bearer',
                'expires_at' => '2026-03-13 00:00:00',
                'email' => 'Salvador@gmail.com',
            ],
        ])->get('/erp/maquinas');

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('tcCorreo');
        $this->assertNull(session('boxipago'));
    }

    public function test_login_screen_clears_expired_token_session(): void
    {
        $response = $this->withSession([
            'boxipago' => [
                'token' => 'token-expirado',
                'token_type' => 'Bearer',
                'expires_at' => '2026-03-13 00:00:00',
                'email' => 'Salvador@gmail.com',
            ],
        ])->get('/login');

        $response->assertOk();
        $response->assertSee('Iniciar sesion');
        $this->assertNull(session('boxipago'));
    }

    public function test_user_can_log_in_when_backend_returns_boxipago_token_fields(): void
    {
        Http::fake([
            config('services.boxipago.login_url') => Http::response([
                'tcMensaje' => 'Login exitoso',
                'tcTokenType' => 'Bearer',
                'tcTokenAccess' => 'xIRGSJNlT0Vj1f3KUhqy7WMHsa22Ar54oXtuGTKEZw2mZbGUpllRPXhayWEB',
                'ltExpiraToken' => '2026-03-13 15:15:34',
            ], 200),
        ]);

        $response = $this->post('/login', [
            'tcCorreo' => 'Salvador@gmail.com',
            'tcPassword' => 'asadito',
        ]);

        $response->assertRedirect(route('erp.section', 'tablero'));
        $this->assertSame('xIRGSJNlT0Vj1f3KUhqy7WMHsa22Ar54oXtuGTKEZw2mZbGUpllRPXhayWEB', session('boxipago.token'));
        $this->assertSame('Bearer', session('boxipago.token_type'));
        $this->assertSame('2026-03-13 15:15:34', session('boxipago.expires_at'));
    }

    public function test_user_can_log_in_when_backend_returns_bearer_token_in_header(): void
    {
        Http::fake([
            config('services.boxipago.login_url') => Http::response([
                'message' => 'Login correcto',
            ], 200, [
                'Authorization' => 'Bearer token-header-456',
            ]),
        ]);

        $response = $this->post('/login', [
            'tcCorreo' => 'Salvador@gmail.com',
            'tcPassword' => 'asadito',
        ]);

        $response->assertRedirect(route('erp.section', 'tablero'));
        $this->assertSame('token-header-456', session('boxipago.token'));
    }

    public function test_user_can_log_in_when_backend_returns_nested_values_access_token(): void
    {
        Http::fake([
            config('services.boxipago.login_url') => Http::response([
                'error' => 0,
                'status' => 1,
                'message' => 'Autenticacion exitosa',
                'values' => [
                    'accessToken' => 'token-values-789',
                    'tokenType' => 'bearer',
                    'expiresInMinutes' => 120,
                ],
            ], 200),
        ]);

        $response = $this->post('/login', [
            'tcCorreo' => 'Salvador@gmail.com',
            'tcPassword' => 'asadito',
        ]);

        $response->assertRedirect(route('erp.section', 'tablero'));
        $this->assertSame('token-values-789', session('boxipago.token'));
        $this->assertSame('bearer', session('boxipago.token_type'));
        $this->assertNotNull(session('boxipago.expires_at'));
    }

    public function test_user_cannot_log_in_with_invalid_credentials(): void
    {
        Http::fake([
            config('services.boxipago.login_url') => Http::response([
                'message' => 'Unauthorized',
            ], 401),
        ]);

        $response = $this->from('/login')->post('/login', [
            'tcCorreo' => 'incorrecto@correo.com',
            'tcPassword' => 'clave-mal',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('tcCorreo');
        $this->assertNull(session('boxipago.token'));
    }

    public function test_machine_section_redirects_to_login_when_backend_rejects_token(): void
    {
        $response = Http::fake([
            config('services.boxipago.machine_url') => Http::response([
                'message' => 'Unauthorized',
            ], 401),
        ]);

        $response = $this->withSession([
            'boxipago' => [
                'token' => 'token-invalido',
                'token_type' => 'Bearer',
                'email' => 'Salvador@gmail.com',
            ],
        ])->get('/erp/maquinas');

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('tcCorreo');
        $this->assertNull(session('boxipago'));
    }

    public function test_product_section_redirects_to_login_when_backend_rejects_token(): void
    {
        Http::fake([
            config('services.boxipago.product_url') => Http::response([
                'message' => 'Unauthorized',
            ], 401),
        ]);

        $response = $this->withSession([
            'boxipago' => [
                'token' => 'token-invalido',
                'token_type' => 'Bearer',
                'email' => 'Salvador@gmail.com',
            ],
        ])->get('/erp/productos');

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('tcCorreo');
        $this->assertNull(session('boxipago'));
    }

    public function test_machine_section_renders_compact_table_detail_modal_and_gps_map(): void
    {
        Http::fake([
            config('services.boxipago.machine_url') => Http::response([
                'tcMensaje' => 'Listado de maquinas por empresa',
                'tnEmpresa' => 1,
                'tnTotal' => 1,
                'laMaquinas' => [[
                    'Maquina' => 1,
                    'Dispositivo' => '281a4946fc0053a5',
                    'Nombre' => 'Vending Boxi',
                    'Estado' => 1,
                    'Ubicacion' => '-17.7892937,-63.2048721',
                    'Latitud' => '-17.7892937',
                    'Longitud' => '-63.2048721',
                    'UbicacionTexto' => 'Madrejon, PagoFacil',
                    'Temperatura' => null,
                    'Ip' => '172.16.13.9',
                    'UltimaConexion' => '2026-03-13 17:21:22',
                ]],
            ], 200),
        ]);

        $response = $this->withSession([
            'boxipago' => [
                'token' => 'token-activo',
                'token_type' => 'Bearer',
                'email' => 'Salvador@gmail.com',
            ],
        ])->get('/erp/maquinas');

        $response->assertOk();
        $response->assertSee('ID MAQUINA');
        $response->assertSee('NOMBRE');
        $response->assertSee('ESTADO');
        $response->assertSee('UBICACION');
        $response->assertSee('ULTIMA CONEXION');
        $response->assertSee('Activa');
        $response->assertSee('Madrejon, PagoFacil');
        $response->assertSee('VER MAS');
        $response->assertSee('INFORMACION GENERAL');
        $response->assertSee('UBICACION GPS');
        $response->assertSee('ABRIR EN MAPA');
        $response->assertSee('openstreetmap.org/export/embed.html');
        $response->assertDontSee('Latitud');
        $response->assertDontSee('Longitud');
        $response->assertDontSee('BOXIPAGO ERP en Laravel. La seccion MAQUINAS consume la API protegida con el token bearer de sesion.');
        Http::assertSent(function (Request $request): bool {
            return $request->url() === config('services.boxipago.machine_url')
                && $request->hasHeader('Authorization', 'Bearer token-activo');
        });
    }

    public function test_machine_section_maps_zero_status_to_desconectada(): void
    {
        Http::fake([
            config('services.boxipago.machine_url') => Http::response([
                'tcMensaje' => 'Listado de maquinas por empresa',
                'tnEmpresa' => 1,
                'tnTotal' => 1,
                'laMaquinas' => [[
                    'Maquina' => 7,
                    'Nombre' => 'Maquina 7',
                    'Estado' => 0,
                    'UbicacionTexto' => 'Zona 7',
                    'UltimaConexion' => '2026-03-13 18:00:00',
                ]],
            ], 200),
        ]);

        $response = $this->withSession([
            'boxipago' => [
                'token' => 'token-activo',
                'token_type' => 'Bearer',
                'email' => 'Salvador@gmail.com',
            ],
        ])->get('/erp/maquinas');

        $response->assertOk();
        $response->assertSee('Desconectada');
    }

    public function test_machine_section_paginates_results_without_scrolling_table(): void
    {
        $machines = collect(range(1, 7))->map(fn (int $index): array => [
            'Maquina' => $index,
            'Nombre' => 'Maquina '.$index,
            'Estado' => 1,
            'UbicacionTexto' => 'Zona '.$index,
            'UltimaConexion' => '2026-03-13 17:21:22',
        ])->all();

        Http::fake([
            config('services.boxipago.machine_url') => Http::response([
                'tcMensaje' => 'Listado de maquinas por empresa',
                'tnEmpresa' => 1,
                'tnTotal' => 7,
                'laMaquinas' => $machines,
            ], 200),
        ]);

        $firstPage = $this->withSession([
            'boxipago' => [
                'token' => 'token-activo',
                'token_type' => 'Bearer',
                'email' => 'Salvador@gmail.com',
            ],
        ])->get('/erp/maquinas');

        $firstPage->assertOk();
        $firstPage->assertSee('Pagina 1 de 2');
        $firstPage->assertSee('Maquina 6');
        $firstPage->assertDontSee('Maquina 7');

        $secondPage = $this->withSession([
            'boxipago' => [
                'token' => 'token-activo',
                'token_type' => 'Bearer',
                'email' => 'Salvador@gmail.com',
            ],
        ])->get('/erp/maquinas?page=2');

        $secondPage->assertOk();
        $secondPage->assertSee('Pagina 2 de 2');
        $secondPage->assertSee('Maquina 7');
        $secondPage->assertDontSee('Maquina 1');
    }

    public function test_product_section_renders_table_detail_modal_and_add_button(): void
    {
        Http::fake([
            config('services.boxipago.product_url') => Http::response([
                'tcMensaje' => 'Listado de productos por empresa',
                'tnEmpresa' => 1,
                'tnTotal' => 1,
                'laProductos' => [[
                    'Producto' => 15,
                    'tcNombre' => 'Cafe americano',
                    'tnPrecio' => 12.5,
                    'tcDetalle' => 'Bebida caliente de 250 ml',
                    'tnUnidad' => 2,
                    'tnContenidoUnidad' => 250,
                    'tnPesoUnitarioGramos' => 250,
                    'lbEstado' => 1,
                ]],
            ], 200),
        ]);

        $response = $this->withSession([
            'boxipago' => [
                'token' => 'token-activo',
                'token_type' => 'Bearer',
                'email' => 'Salvador@gmail.com',
            ],
        ])->get('/erp/productos');

        $response->assertOk();
        $response->assertSee('ID PRODUCTO');
        $response->assertSee('Cafe americano');
        $response->assertSee('12.50');
        $response->assertSee('A&Ntilde;ADIR PRODUCTO', false);
        $response->assertSee('VER MAS');
        $response->assertSee('INFORMACION COMPLETA DEL BACKEND');
        $response->assertSee('Registrar producto');
        $response->assertSee('ENVIAR AL BACKEND');
        Http::assertSent(function (Request $request): bool {
            return $request->url() === config('services.boxipago.product_url')
                && $request->hasHeader('Authorization', 'Bearer token-activo');
        });
    }

    public function test_product_form_posts_to_backend_without_local_persistence(): void
    {
        Http::fake([
            config('services.boxipago.product_url') => Http::response([
                'tcMensaje' => 'Producto registrado correctamente',
            ], 201),
        ]);

        $payload = [
            'tcNombre' => 'Cafe americano',
            'tnPrecio' => '12.5',
            'tcDetalle' => 'Bebida caliente de 250 ml',
            'tnUnidad' => '2',
            'tnContenidoUnidad' => '250',
            'tnPesoUnitarioGramos' => '250',
            'lbEstado' => '1',
        ];

        $response = $this->withSession([
            'boxipago' => [
                'token' => 'token-activo',
                'token_type' => 'Bearer',
                'email' => 'Salvador@gmail.com',
            ],
        ])->post('/erp/productos', $payload);

        $response->assertRedirect(route('erp.section', 'productos'));
        $response->assertSessionHas('product_status', 'Producto registrado correctamente');
        Http::assertSent(function (Request $request): bool {
            $data = $request->data();

            return $request->method() === 'POST'
                && $request->url() === config('services.boxipago.product_url')
                && $request->hasHeader('Authorization', 'Bearer token-activo')
                && $data['tcNombre'] === 'Cafe americano'
                && $data['tnUnidad'] === 2
                && $data['lbEstado'] === 1;
        });
    }

    public function test_user_can_close_session(): void
    {
        $this->withSession([
            'boxipago' => [
                'token' => 'token-activo',
                'email' => 'Salvador@gmail.com',
            ],
        ]);

        $response = $this->post('/logout');

        $response->assertRedirect(route('login'));
        $this->assertNull(session('boxipago'));
    }
}
