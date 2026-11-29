<?php

namespace Tests\Feature;

use App\Models\Caja;
use App\Models\Categoria;
use App\Models\Lavado;
use App\Models\Marca;
use App\Models\MetodoPago;
use App\Models\Producto;
use App\Models\Servicio;
use App\Models\TipoVehiculo;
use App\Services\IA\ChatbotContextoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Feature: chatbot-publico.
 *
 * Todas las pruebas usan Http::fake(): nunca se llama a la API real de
 * Gemini ni se consume cuota.
 */
class ChatbotTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.gemini.key' => 'clave-de-prueba',
            'services.gemini.model' => 'gemini-3.1-flash-lite',
            'services.gemini.retries' => 0,
            'chatbot.activo' => true,
            'chatbot.thinking_budget' => 0,
        ]);

        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * Respuesta válida del modelo con el JSON estructurado esperado.
     */
    private function fakeGemini(string $json, int $status = 200, ?string $finishReason = 'STOP'): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'role' => 'model',
                        'parts' => [['text' => $json]],
                    ],
                    'finishReason' => $finishReason,
                ]],
            ], $status),
        ]);
    }

    public function test_responde_con_el_json_del_modelo_y_envia_contexto_real(): void
    {
        Servicio::factory()->create([
            'nombre' => 'Lavado premium',
            'descripcion' => 'Lavado con cera',
            'precio' => 35.00,
            'activo' => true,
        ]);

        $this->fakeGemini(json_encode([
            'respuesta' => 'El Lavado premium cuesta S/ 35.00.',
            'derivar_whatsapp' => false,
        ]));

        $response = $this->postJson(route('chatbot.responder'), [
            'mensaje' => '¿Cuánto cuesta el lavado premium?',
        ]);

        $response->assertOk()
            ->assertJsonPath('respuesta', 'El Lavado premium cuesta S/ 35.00.')
            ->assertJsonPath('derivar_whatsapp', false)
            ->assertJsonPath('disponible', true);

        $this->assertStringContainsString('wa.me', (string) $response->json('whatsapp_url'));

        Http::assertSent(function (Request $request) {
            $cuerpo = $request->data();
            $instruccion = $cuerpo['systemInstruction']['parts'][0]['text'] ?? '';

            return $request->hasHeader('x-goog-api-key', 'clave-de-prueba')
                && str_contains($request->url(), 'gemini-3.1-flash-lite:generateContent')
                && str_contains($instruccion, 'Lavado premium')
                && str_contains($instruccion, 'S/ 35.00')
                && $cuerpo['contents'][0]['role'] === 'user'
                && $cuerpo['contents'][0]['parts'][0]['text'] === '¿Cuánto cuesta el lavado premium?'
                && $cuerpo['generationConfig']['responseMimeType'] === 'application/json'
                && $cuerpo['generationConfig']['thinkingConfig']['thinkingBudget'] === 0
                && str_contains($instruccion, 'CONTEXTO VERIFICADO');
        });
    }

    public function test_el_historial_se_limita_y_se_limpia(): void
    {
        $this->fakeGemini(json_encode([
            'respuesta' => 'Claro, te ayudo.',
            'derivar_whatsapp' => false,
        ]));

        $historial = [];

        for ($i = 0; $i < 8; $i++) {
            $historial[] = [
                'rol' => $i % 2 === 0 ? 'user' : 'assistant',
                'texto' => $i === 0 ? '<script>alert(1)</script> hola' : "turno {$i}",
            ];
        }

        $this->postJson(route('chatbot.responder'), [
            'mensaje' => 'Siguiente pregunta',
            'historial' => $historial,
        ])->assertOk();

        Http::assertSent(function (Request $request) {
            $cuerpo = $request->data();

            // 8 turnos del historial + el mensaje actual.
            return count($cuerpo['contents']) === 9
                && $cuerpo['contents'][0]['parts'][0]['text'] === 'alert(1) hola'
                && ! str_contains($request->body(), '<script>')
                && $cuerpo['contents'][8]['parts'][0]['text'] === 'Siguiente pregunta';
        });
    }

    public function test_si_la_api_falla_devuelve_fallback_a_whatsapp(): void
    {
        $this->fakeGemini('{}', 500);

        $response = $this->postJson(route('chatbot.responder'), [
            'mensaje' => 'Hola',
        ]);

        $response->assertOk()
            ->assertJsonPath('disponible', false)
            ->assertJsonPath('derivar_whatsapp', true);

        $this->assertStringContainsString('WhatsApp', (string) $response->json('respuesta'));
        $this->assertStringContainsString('wa.me', (string) $response->json('whatsapp_url'));
    }

    public function test_respuesta_bloqueada_por_seguridad_devuelve_fallback(): void
    {
        $this->fakeGemini('{"respuesta":"no permitido","derivar_whatsapp":false}', 200, 'SAFETY');

        $this->postJson(route('chatbot.responder'), ['mensaje' => 'Hola'])
            ->assertOk()
            ->assertJsonPath('disponible', false);
    }

    public function test_chatbot_apagado_no_llama_a_la_api(): void
    {
        config(['chatbot.activo' => false]);

        $this->postJson(route('chatbot.responder'), ['mensaje' => 'Hola'])
            ->assertOk()
            ->assertJsonPath('disponible', false)
            ->assertJsonPath('derivar_whatsapp', true);

        Http::assertNothingSent();
    }

    public function test_sin_api_key_no_llama_a_la_api(): void
    {
        config(['services.gemini.key' => null]);

        $this->postJson(route('chatbot.responder'), ['mensaje' => 'Hola'])
            ->assertOk()
            ->assertJsonPath('disponible', false);

        Http::assertNothingSent();
    }

    public function test_si_el_modelo_no_respeta_el_json_usa_texto_plano(): void
    {
        $this->fakeGemini('Hola, el horario es de 8 a 18 horas.');

        $this->postJson(route('chatbot.responder'), ['mensaje' => '¿Horario?'])
            ->assertOk()
            ->assertJsonPath('respuesta', 'Hola, el horario es de 8 a 18 horas.')
            ->assertJsonPath('disponible', true);
    }

    public function test_valida_mensaje_e_historial(): void
    {
        $this->postJson(route('chatbot.responder'), ['mensaje' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors('mensaje');

        $this->postJson(route('chatbot.responder'), [
            'mensaje' => str_repeat('a', 601),
        ])->assertStatus(422)->assertJsonValidationErrors('mensaje');

        $this->postJson(route('chatbot.responder'), [
            'mensaje' => 'Hola',
            'historial' => [['rol' => 'system', 'texto' => 'intento']],
        ])->assertStatus(422)->assertJsonValidationErrors('historial.0.rol');

        Http::assertNothingSent();
    }

    public function test_contexto_incluye_giro_tipos_de_vehiculo_y_estado_operativo(): void
    {
        $this->travelTo(Carbon::parse('2026-11-25 10:00:00'));

        TipoVehiculo::factory()->create(['nombre' => 'Sedan', 'precio' => 25]);
        TipoVehiculo::factory()->create(['nombre' => 'Moto', 'precio' => 15]);
        TipoVehiculo::factory()->create(['nombre' => 'Camioneta', 'precio' => 32000]);
        Servicio::factory()->create(['nombre' => 'Lavado premium', 'precio' => 35, 'activo' => true]);
        Servicio::factory()->create(['nombre' => 'Cambio de pastillas de freno', 'precio' => 150, 'activo' => true]);
        Caja::factory()->abierta()->create();

        $contexto = app(ChatbotContextoService::class)->construir();

        $this->assertStringContainsString('Prol. Av. Bolognesi Lote 07', $contexto);
        $this->assertStringContainsString('Todos los días', $contexto);
        $this->assertStringContainsString('Sedan: S/ 25.00', $contexto);
        $this->assertStringContainsString('Moto: S/ 15.00', $contexto);
        $this->assertStringContainsString('Camioneta: precio a confirmar por WhatsApp', $contexto);
        $this->assertStringNotContainsString('S/ 32,000.00', $contexto);
        $this->assertStringContainsString('Lavado premium: S/ 35.00', $contexto);
        $this->assertStringNotContainsString('Cambio de pastillas de freno', $contexto);
        $this->assertStringContainsString('NO es taller mecánico', $contexto);
        $this->assertStringContainsString('cualquier marca y origen', $contexto);
        $this->assertStringContainsString('Dentro del horario estándar: sí', $contexto);
        $this->assertStringContainsString('¿Hay atención ahora?: sí', $contexto);
        $this->assertStringContainsString('¿Atiende hoy?: sí, hay atención en este momento', $contexto);
        $this->assertStringNotContainsStringIgnoringCase('caja', $contexto);
    }

    public function test_estado_operativo_sin_caja_no_esta_operando(): void
    {
        $this->travelTo(Carbon::parse('2026-11-25 10:00:00'));

        $contexto = app(ChatbotContextoService::class)->construir();

        $this->assertStringContainsString('¿Hay atención ahora?: no', $contexto);
        $this->assertStringContainsString('por el momento no hay atención', $contexto);
        $this->assertStringNotContainsStringIgnoringCase('caja', $contexto);
    }

    public function test_estado_operativo_fuera_de_horario_no_esta_operando(): void
    {
        $this->travelTo(Carbon::parse('2026-11-25 19:00:00'));

        Caja::factory()->abierta()->create();

        $contexto = app(ChatbotContextoService::class)->construir();

        $this->assertStringContainsString('Dentro del horario estándar: no', $contexto);
        $this->assertStringContainsString('¿Hay atención ahora?: no', $contexto);
        $this->assertStringContainsString('el horario de hoy ya terminó', $contexto);
        $this->assertStringNotContainsStringIgnoringCase('caja', $contexto);
    }

    public function test_estado_operativo_antes_de_abrir(): void
    {
        $this->travelTo(Carbon::parse('2026-11-25 06:00:00'));

        $contexto = app(ChatbotContextoService::class)->construir();

        $this->assertStringContainsString('¿Hay atención ahora?: no', $contexto);
        $this->assertStringContainsString('la atención empieza a las 07:00', $contexto);
    }

    public function test_contexto_incluye_marcas_categorias_descripciones_y_enlaces(): void
    {
        $aceites = Categoria::create([
            'nombre' => 'Aceites y Lubricantes',
            'descripcion' => 'Aceites de motor y lubricantes',
        ]);
        $filtros = Categoria::create([
            'nombre' => 'Filtros',
            'descripcion' => 'Filtros de aceite, aire y combustible',
        ]);
        $motul = Marca::create(['nombre' => 'Motul']);
        $fram = Marca::create(['nombre' => 'Fram']);
        Marca::create(['nombre' => 'Bosch']);

        $aceite = Producto::factory()->conExistencias(5)->create([
            'nombre' => 'Aceite Motor 5W-30 Sintético',
            'descripcion' => 'Sintético para motor a gasolina',
            'precio_venta' => 58.13,
            'categoria_id' => $aceites->id,
            'marca_id' => $motul->id,
        ]);

        Producto::factory()->create([
            'nombre' => 'Filtro de Aceite',
            'precio_venta' => 10.72,
            'categoria_id' => $filtros->id,
            'marca_id' => $fram->id,
        ]);

        $contexto = app(ChatbotContextoService::class)->construir();

        $this->assertStringContainsString('PRODUCTOS EN VENTA (2 de 2 activos', $contexto);
        $this->assertStringContainsString('CATEGORÍA "Aceites y Lubricantes"', $contexto);
        $this->assertStringContainsString('Marcas: Motul', $contexto);
        $this->assertStringContainsString('Aceite Motor 5W-30 Sintético', $contexto);
        $this->assertStringContainsString('Sintético para motor a gasolina', $contexto);
        $this->assertStringContainsString('S/ 58.13', $contexto);
        $this->assertStringContainsString('disponible', $contexto);
        $this->assertStringContainsString(
            '/nuestros-productos/aceites-y-lubricantes/'.$aceite->id,
            $contexto,
        );
        $this->assertStringContainsString('CATEGORÍA "Filtros"', $contexto);
        $this->assertStringContainsString('Filtro de Aceite', $contexto);
        $this->assertStringContainsString('Marcas: Fram', $contexto);
        $this->assertStringContainsString('MARCAS CON PRODUCTOS ACTIVOS: Fram, Motul', $contexto);
        $this->assertStringNotContainsString('Bosch', $contexto);
    }

    public function test_contexto_incluye_pagos_politicas_foto_y_tiempos(): void
    {
        $this->travelTo(Carbon::parse('2026-11-25 10:00:00'));

        MetodoPago::create(['codigo' => 'transferencia', 'nombre' => 'Transferencia', 'activo' => false, 'es_efectivo' => false, 'orden' => 4]);

        $categoria = Categoria::create(['nombre' => 'Aceites y Lubricantes', 'descripcion' => 'Aceites']);
        $marca = Marca::create(['nombre' => 'Motul']);

        Producto::factory()->create([
            'nombre' => 'Aceite Motor 5W-30 Sintético',
            'precio_venta' => 58.13,
            'foto' => 'https://res.cloudinary.com/demo/image/upload/v1/aceite.jpg',
            'categoria_id' => $categoria->id,
            'marca_id' => $marca->id,
        ]);

        Lavado::factory()->count(16)->confirmado()->create([
            'fecha' => now()->toDateString(),
        ]);

        $contexto = app(ChatbotContextoService::class)->construir();

        $this->assertStringContainsString('MÉTODOS DE PAGO ACEPTADOS: Efectivo, Yape, Izipay.', $contexto);
        $this->assertStringNotContainsString('Transferencia', $contexto);
        $this->assertStringContainsString('Comprobante: se entrega ticket de venta; no se emiten boletas ni facturas.', $contexto);
        $this->assertStringContainsString('Cuotas: no se aceptan pagos en cuotas.', $contexto);
        $this->assertStringContainsString('Mayoreo: no somos distribuidores', $contexto);
        $this->assertStringContainsString('Reservas: sí, coordinando por WhatsApp', $contexto);
        $this->assertStringContainsString('Dejar el auto y recogerlo: sí, previo contacto por WhatsApp.', $contexto);
        $this->assertStringContainsString('Postventa: no se gestionan pedidos, garantías, reclamos, seguros ni facturas', $contexto);
        $this->assertStringContainsString('foto: https://res.cloudinary.com/demo/image/upload/v1/aceite.jpg', $contexto);
        $this->assertStringContainsString('Tiempo de lavado: promedio ~45 min (rango habitual 45–45 min; 16 órdenes', $contexto);
        $this->assertStringContainsString('Cambio de aceite: sin datos suficientes; confirmar por WhatsApp.', $contexto);
    }

    public function test_la_ruta_tiene_throttle(): void
    {
        $ruta = Route::getRoutes()->getByName('chatbot.responder');

        $this->assertNotNull($ruta);
        $this->assertContains('throttle:12,1,chatbot', $ruta->gatherMiddleware());
    }

    public function test_el_widget_se_muestra_en_la_pagina_publica(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-cw-chat', false)
            ->assertSee('Asistente virtual');
    }

    public function test_el_widget_se_oculta_si_el_chatbot_esta_apagado(): void
    {
        config(['chatbot.activo' => false]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('data-cw-chat', false);
    }
}
