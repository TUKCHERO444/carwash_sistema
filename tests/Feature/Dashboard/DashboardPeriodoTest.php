<?php

namespace Tests\Feature\Dashboard;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * El selector de período del dashboard debe respetar 7, 30 y el mes en curso.
 *
 * Regresión: `periodo=mes` se casteaba a entero (0) y caía siempre en 30 días.
 */
class DashboardPeriodoTest extends TestCase
{
    use RefreshDatabase;

    public function test_periodo_mes_usa_el_mes_en_curso_y_conserva_su_estado(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('dashboard', ['periodo' => 'mes']));

        $response->assertOk();
        $response->assertViewHas('periodo', 'mes');
        $response->assertViewHas(
            'serie',
            fn (array $serie) => count($serie['dias']) === CarbonImmutable::today()->day
        );
    }

    public function test_periodos_de_7_y_30_dias_mantienen_sus_rangos(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard', ['periodo' => '7']))
            ->assertOk()
            ->assertViewHas('periodo', '7')
            ->assertViewHas('serie', fn (array $serie) => count($serie['dias']) === 7);

        $this->actingAs($user)
            ->get(route('dashboard', ['periodo' => '30']))
            ->assertOk()
            ->assertViewHas('periodo', '30')
            ->assertViewHas('serie', fn (array $serie) => count($serie['dias']) === 30);
    }

    public function test_periodo_invalido_cae_en_30_dias(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard', ['periodo' => 'otro']))
            ->assertOk()
            ->assertViewHas('periodo', '30')
            ->assertViewHas('serie', fn (array $serie) => count($serie['dias']) === 30);
    }
}
