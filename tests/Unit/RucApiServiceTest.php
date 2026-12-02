<?php

namespace Tests\Unit;

use App\Services\RucApiService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RucApiServiceTest extends TestCase
{
    private RucApiService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new RucApiService;

        config([
            'services.ruc_api.url' => 'https://api.json.pe/api/ruc',
            'services.ruc_api.token' => 'token-de-prueba',
        ]);
    }

    private function desconfigurarApi(): void
    {
        config([
            'services.ruc_api.url' => null,
            'services.ruc_api.token' => null,
        ]);
    }

    public function test_maps_company_data_from_successful_response(): void
    {
        Http::fake([
            'https://api.json.pe/api/ruc' => Http::response([
                'success' => true,
                'message' => 'exito',
                'data' => [
                    'ruc' => '20123456789',
                    'razon_social' => 'DISTRIBUIDORA ANDINA S.A.C.',
                    'direccion' => 'AV. REPUBLICA DE PANAMA 3721',
                    'estado' => 'ACTIVO',
                    'condicion' => 'HABIDO',
                ],
            ]),
        ]);

        $this->assertSame([
            'ruc' => '20123456789',
            'razon_social' => 'DISTRIBUIDORA ANDINA S.A.C.',
            'direccion' => 'AV. REPUBLICA DE PANAMA 3721',
            'estado_tributario' => 'ACTIVO',
            'condicion' => 'HABIDO',
        ], $this->service->buscarPorRuc('20123456789'));
    }

    public function test_sends_post_with_bearer_token_and_ruc(): void
    {
        Http::fake([
            'https://api.json.pe/api/ruc' => Http::response([
                'success' => true,
                'data' => ['ruc' => '20123456789', 'razon_social' => 'EMPRESA SAC'],
            ]),
        ]);

        $this->service->buscarPorRuc('20123456789');

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://api.json.pe/api/ruc'
                && $request->method() === 'POST'
                && $request->hasHeader('Authorization', 'Bearer token-de-prueba')
                && ($request->data()['ruc'] ?? null) === '20123456789';
        });
    }

    public function test_accepts_alias_fields_and_list_payload(): void
    {
        Http::fake([
            'https://api.json.pe/api/ruc' => Http::response([
                'success' => true,
                'data' => [[
                    'ruc' => '20123456789',
                    'nombre_o_razon_social' => 'EMPRESA ALIAS SAC',
                    'domicilio_fiscal' => 'AV. SIEMPRE VIVA 123',
                    'estado_tributario' => 'ACTIVO',
                    'condicion_domicilio' => 'HABIDO',
                ]],
            ]),
        ]);

        $this->assertSame([
            'ruc' => '20123456789',
            'razon_social' => 'EMPRESA ALIAS SAC',
            'direccion' => 'AV. SIEMPRE VIVA 123',
            'estado_tributario' => 'ACTIVO',
            'condicion' => 'HABIDO',
        ], $this->service->buscarPorRuc('20123456789'));
    }

    public function test_returns_empty_when_success_is_false(): void
    {
        Http::fake([
            'https://api.json.pe/api/ruc' => Http::response([
                'success' => false,
                'message' => 'No encontrado',
                'data' => null,
            ]),
        ]);

        $this->assertSame([], $this->service->buscarPorRuc('20123456789'));
    }

    public function test_returns_empty_when_data_is_empty(): void
    {
        Http::fake([
            'https://api.json.pe/api/ruc' => Http::response(['success' => true, 'data' => []]),
        ]);

        $this->assertSame([], $this->service->buscarPorRuc('20123456789'));
    }

    public function test_returns_empty_on_non_ok_http_status(): void
    {
        Http::fake([
            'https://api.json.pe/api/ruc' => Http::response(['success' => false], 404),
        ]);

        $this->assertSame([], $this->service->buscarPorRuc('20123456789'));
    }

    public function test_returns_empty_when_api_not_configured(): void
    {
        $this->desconfigurarApi();

        $this->assertSame([], $this->service->buscarPorRuc('20123456789'));
    }

    public function test_returns_empty_on_connection_exception(): void
    {
        Http::fake([
            'https://api.json.pe/api/ruc' => fn () => throw new ConnectionException('Timeout'),
        ]);

        $this->assertSame([], $this->service->buscarPorRuc('20123456789'));
    }

    public function test_returns_empty_on_invalid_ruc(): void
    {
        Http::fake([
            'https://api.json.pe/api/ruc' => Http::response(['success' => true]),
        ]);

        $this->assertSame([], $this->service->buscarPorRuc('123'));

        Http::assertNothingSent();
    }

    public function test_filters_empty_fields_from_response(): void
    {
        Http::fake([
            'https://api.json.pe/api/ruc' => Http::response([
                'success' => true,
                'data' => [
                    'ruc' => '20123456789',
                    'razon_social' => 'EMPRESA SAC',
                    'direccion' => '',
                    'estado' => null,
                    'condicion' => '',
                ],
            ]),
        ]);

        $this->assertSame([
            'ruc' => '20123456789',
            'razon_social' => 'EMPRESA SAC',
        ], $this->service->buscarPorRuc('20123456789'));
    }
}
