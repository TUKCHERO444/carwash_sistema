@extends('layouts.app')

@section('content')
@php
    $totalSemana = array_sum(array_map(fn ($dia) => $dia->atenciones, $dias));
    $pico = count($dias) > 0 ? max(array_map(fn ($dia) => $dia->atenciones, $dias)) : 0;
    $personalMax = count($dias) > 0 ? max(array_map(fn ($dia) => $dia->personal, $dias)) : 0;
    $parametros = $parametros ?? [];
@endphp

<div class="p-4 sm:p-6 space-y-4 sm:space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-primary">IA operativa</h1>
            <p class="text-sm text-secondary mt-1">
                Demanda, tiempos de atención y dotación calculados con los datos del local.
            </p>
        </div>

        <form method="POST" action="{{ route('ia.entrenar') }}">
            @csrf
            @if (config('ia.activo'))
                <button type="submit"
                        data-confirm="¿Reentrenar los modelos de ETA, cambios y demanda con los datos actuales?"
                        data-confirm-button="Sí, reentrenar"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    Reentrenar
                </button>
            @endif
        </form>
    </div>

    @if (session('success'))
        <div role="alert" class="px-4 py-3 rounded-lg bg-green-100 text-green-800 border border-green-200 text-sm">
            {{ session('success') }}
        </div>
    @endif
    @if (session('info'))
        <div role="alert" class="px-4 py-3 rounded-lg bg-blue-100 text-blue-800 border border-blue-200 text-sm">
            {{ session('info') }}
        </div>
    @endif

    @php
        $salud = $saludEta ?? null;
    @endphp

    <div class="bg-surface border border-main rounded-xl p-5 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="text-base font-semibold text-primary">Salud del modelo</h2>
                <p class="text-xs text-secondary mt-1">
                    Promesa al registrar vs. tiempo real de cierre · últimos 30 días
                </p>
            </div>

            @if ($salud && $salud['alerta'])
                <span class="inline-flex w-fit items-center rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-800">
                    Deriva detectada
                </span>
            @elseif ($salud && $salud['disponible'] && ! $salud['confiable'])
                <span class="inline-flex w-fit items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">
                    Provisional
                </span>
            @elseif ($salud && $salud['disponible'])
                <span class="inline-flex w-fit items-center rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-800">
                    Estable
                </span>
            @endif
        </div>

        @if (! $salud || ! $salud['disponible'])
            <p class="mt-3 text-sm text-secondary">
                Aún no hay tickets con estimación guardada. La métrica se completa al registrar
                y confirmar tickets nuevos.
            </p>
        @else
            <div class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div>
                    <p class="text-xs text-secondary">MAE vivo</p>
                    <p class="font-semibold text-primary">{{ number_format($salud['mae'], 1) }} min</p>
                </div>
                <div>
                    <p class="text-xs text-secondary">Tickets medidos</p>
                    <p class="font-semibold text-primary">{{ $salud['n'] }} / {{ $salud['minimo'] }}</p>
                </div>
                <div>
                    <p class="text-xs text-secondary">MAE de entrenamiento</p>
                    <p class="font-semibold text-primary">
                        {{ $salud['mae_entrenamiento'] !== null ? number_format($salud['mae_entrenamiento'], 1).' min' : '—' }}
                    </p>
                </div>
                <div>
                    <p class="text-xs text-secondary">Umbral de alerta</p>
                    <p class="font-semibold text-primary">
                        {{ $salud['umbral'] !== null ? number_format($salud['umbral'], 1).' min' : '—' }}
                    </p>
                </div>
            </div>

            @if ($salud['alerta'])
                <p class="mt-3 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
                    El error real supera en más de 20 % al de entrenamiento. Conviene reentrenar
                    y revisar los datos recientes.
                </p>
            @elseif (! $salud['confiable'])
                <p class="mt-3 text-xs text-secondary">
                    Métrica provisional: se necesitan al menos {{ $salud['minimo'] }} tickets
                    para considerar la alerta.
                </p>
            @endif

            @if ($salud['demo'])
                <p class="mt-3 rounded-lg bg-amber-50 px-4 py-2 text-xs text-amber-700">
                    Incluye promesas simuladas de la historia de demostración. No uses esta
                    tarjeta como métrica real hasta operar con tickets propios.
                </p>
            @endif
        @endif
    </div>

    @php
        $saludCambio = $saludCambio ?? null;
    @endphp
    <div class="bg-surface border border-main rounded-xl p-5 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="text-base font-semibold text-primary">Salud del modelo · cambios de aceite</h2>
                <p class="text-xs text-secondary mt-1">
                    Promesa al registrar vs. tiempo real de cierre · últimos 30 días
                </p>
            </div>

            @if ($saludCambio && $saludCambio['alerta'])
                <span class="inline-flex w-fit items-center rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-800">Deriva detectada</span>
            @elseif ($saludCambio && $saludCambio['disponible'] && ! $saludCambio['confiable'])
                <span class="inline-flex w-fit items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">Provisional</span>
            @elseif ($saludCambio && $saludCambio['disponible'])
                <span class="inline-flex w-fit items-center rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-800">Estable</span>
            @endif
        </div>

        @if (! $saludCambio || ! $saludCambio['disponible'])
            <p class="mt-3 text-sm text-secondary">
                Aún no hay cambios de aceite con estimación guardada.
            </p>
        @else
            <div class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div>
                    <p class="text-xs text-secondary">MAE vivo</p>
                    <p class="font-semibold text-primary">{{ number_format($saludCambio['mae'], 1) }} min</p>
                </div>
                <div>
                    <p class="text-xs text-secondary">Tickets medidos</p>
                    <p class="font-semibold text-primary">{{ $saludCambio['n'] }} / {{ $saludCambio['minimo'] }}</p>
                </div>
                <div>
                    <p class="text-xs text-secondary">MAE de entrenamiento</p>
                    <p class="font-semibold text-primary">
                        {{ $saludCambio['mae_entrenamiento'] !== null ? number_format($saludCambio['mae_entrenamiento'], 1).' min' : '—' }}
                    </p>
                </div>
                <div>
                    <p class="text-xs text-secondary">Umbral de alerta</p>
                    <p class="font-semibold text-primary">
                        {{ $saludCambio['umbral'] !== null ? number_format($saludCambio['umbral'], 1).' min' : '—' }}
                    </p>
                </div>
            </div>

            @if ($saludCambio['demo'])
                <p class="mt-3 rounded-lg bg-amber-50 px-4 py-2 text-xs text-amber-700">
                    Incluye promesas simuladas de la historia de demostración.
                </p>
            @endif
        @endif
    </div>

    @if ($metodo === 'desactivado')
        <div role="status" class="bg-surface border border-main rounded-xl p-10 shadow-sm text-center">
            <p class="text-primary font-medium">El módulo de IA está desactivado temporalmente</p>
            <p class="text-sm text-secondary mt-1 max-w-md mx-auto">
                Un administrador puede reactivarlo con <code class="text-xs">IA_ACTIVO=true</code>.
                Los lavados y la caja siguen funcionando con normalidad.
            </p>
        </div>
    @elseif (count($dias) === 0)
        <div class="bg-surface border border-main rounded-xl p-10 shadow-sm text-center">
            <p class="text-primary font-medium">Aún no hay datos suficientes para pronosticar</p>
            <p class="text-sm text-secondary mt-1 max-w-md mx-auto">
                El pronóstico se activa cuando existan al menos seis semanas de atenciones
                confirmadas. Mientras tanto, el sistema no inventa una cifra.
            </p>
        </div>
    @else
        {{-- KPIs --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-surface border border-main rounded-xl p-5 shadow-sm">
                <p class="text-sm text-secondary">Próximos 7 días</p>
                <p class="mt-1 text-2xl font-semibold text-primary">{{ number_format($totalSemana, 0) }}</p>
                <p class="text-xs text-secondary mt-1">atenciones previstas</p>
            </div>
            <div class="bg-surface border border-main rounded-xl p-5 shadow-sm">
                <p class="text-sm text-secondary">Día pico</p>
                <p class="mt-1 text-2xl font-semibold text-primary">{{ number_format($pico, 0) }}</p>
                <p class="text-xs text-secondary mt-1">máximo del horizonte</p>
            </div>
            <div class="bg-surface border border-main rounded-xl p-5 shadow-sm">
                <p class="text-sm text-secondary">Trabajadores sugeridos</p>
                <p class="mt-1 text-2xl font-semibold text-primary">{{ $personalMax }}</p>
                <p class="text-xs text-secondary mt-1">máximo por día</p>
            </div>
            <div class="bg-surface border border-main rounded-xl p-5 shadow-sm">
                <p class="text-sm text-secondary">Error medio (MAE)</p>
                <p class="mt-1 text-2xl font-semibold text-primary">
                    {{ $metricas ? number_format($metricas->mae, 1) : '—' }}
                </p>
                <p class="text-xs text-secondary mt-1">
                    {{ $metricas ? 'atenciones por día · '.$metodo : $metodo }}
                </p>
            </div>
        </div>

        {{-- Gráfico --}}
        <div class="bg-surface border border-main rounded-xl p-5 shadow-sm">
            <h2 class="text-base font-semibold text-primary mb-4">Histórico y pronóstico</h2>
            <div class="h-72">
                <canvas id="ia-pronostico-chart" aria-label="Gráfico de histórico y pronóstico de atenciones" role="img"></canvas>
            </div>
        </div>

        {{-- Tabla --}}
        <div class="bg-surface border border-main rounded-xl shadow-sm overflow-x-auto">
            <table class="min-w-full divide-y divide-main">
                <thead class="bg-gray-50 dark:bg-slate-800/50">
                    <tr>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Fecha</th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Día</th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Atenciones</th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Rango 80 %</th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Trabajadores</th>
                    </tr>
                </thead>
                <tbody class="bg-surface divide-y divide-main">
                    @foreach ($dias as $dia)
                        <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-primary">
                                {{ \Carbon\Carbon::parse($dia->fecha)->format('d/m/Y') }}
                            </td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">
                                {{ $dia->diaSemana }}
                                @if ($dia->feriado)
                                    <span class="ml-1 inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">Feriado</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm font-semibold text-primary">
                                {{ number_format($dia->atenciones, 0) }}
                            </td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">
                                {{ number_format($dia->minimo, 0) }}–{{ number_format($dia->maximo, 0) }}
                            </td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">
                                {{ $dia->personal }} {{ $dia->personal === 1 ? 'trabajador' : 'trabajadores' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Dotación recomendada --}}
        @php
            $dotacion = $dotacion ?? [];
            $historicoDotacion = $historicoDotacion ?? [];
            $saludDotacion = $saludDotacion ?? ['estado' => 'Provisional', 'n' => 0, 'minimo' => 28, 'mae' => null, 'demo' => false];
            $recomendadoMax = count($dotacion) > 0 ? max(array_map(fn ($d) => (int) $d['recomendado'], $dotacion)) : 0;
            $faltanteMax = count($dotacion) > 0 ? max(array_map(fn ($d) => (int) $d['faltante'], $dotacion)) : 0;
            $historicoValido = array_values(array_filter($historicoDotacion, fn ($fila) => $fila['valido']));
            $historicoIncompletos = count(array_filter($historicoDotacion, fn ($fila) => $fila['incompleto']));
            $historicoExcluidos = count($historicoDotacion) - count($historicoValido);
            $estadoDotacion = $saludDotacion['estado'] ?? 'Provisional';
            $badgeDotacion = $estadoDotacion === 'Cumple'
                ? 'bg-green-100 text-green-800'
                : ($estadoDotacion === 'Revisar' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800');
        @endphp

        <div class="bg-surface border border-main rounded-xl shadow-sm">
            <div class="p-5 border-b border-main flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-primary">Dotación recomendada · próximos 7 días</h2>
                    <p class="text-xs text-secondary mt-1">
                        Un solo pool: lavado y cambios de aceite. Solo consulta; el horario se arma fuera del sistema.
                    </p>
                </div>
                <span class="inline-flex w-fit items-center rounded-full px-3 py-1 text-xs font-semibold {{ $badgeDotacion }}">
                    {{ $estadoDotacion }}
                </span>
            </div>

            @if (count($dotacion) === 0)
                <p class="p-5 text-sm text-secondary">Aún no hay recomendaciones guardadas.</p>
            @else
                <div class="p-5 grid grid-cols-2 sm:grid-cols-4 gap-4 border-b border-main">
                    <div>
                        <p class="text-xs text-secondary">Máximo recomendado</p>
                        <p class="mt-1 text-2xl font-semibold text-primary">{{ $recomendadoMax }}</p>
                        <p class="text-xs text-secondary">trabajadores</p>
                    </div>
                    <div>
                        <p class="text-xs text-secondary">Faltante máximo</p>
                        <p class="mt-1 text-2xl font-semibold {{ $faltanteMax > 0 ? 'text-red-600 dark:text-red-400' : 'text-primary' }}">
                            {{ $faltanteMax }}
                        </p>
                        <p class="text-xs text-secondary">contra activos</p>
                    </div>
                    <div>
                        <p class="text-xs text-secondary">MAE de dotación</p>
                        <p class="mt-1 text-2xl font-semibold text-primary">
                            {{ $saludDotacion['mae'] !== null ? number_format($saludDotacion['mae'], 1) : '—' }}
                        </p>
                        <p class="text-xs text-secondary">trabajador(es)</p>
                    </div>
                    <div>
                        <p class="text-xs text-secondary">Días medidos</p>
                        <p class="mt-1 text-2xl font-semibold text-primary">
                            {{ $saludDotacion['n'] ?? 0 }} / {{ $saludDotacion['minimo'] ?? 28 }}
                        </p>
                        <p class="text-xs text-secondary">para dar el MAE</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-main">
                        <thead class="bg-gray-50 dark:bg-slate-800/50">
                            <tr>
                                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Fecha</th>
                                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Día</th>
                                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Atenciones</th>
                                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Duración</th>
                                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Recomendado</th>
                                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Rango</th>
                                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Faltante</th>
                                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Origen</th>
                            </tr>
                        </thead>
                        <tbody class="bg-surface divide-y divide-main">
                            @foreach ($dotacion as $d)
                                <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-primary">
                                        {{ \Carbon\Carbon::parse($d['fecha'])->format('d/m/Y') }}
                                    </td>
                                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">{{ $d['dia'] }}</td>
                                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">{{ number_format($d['atenciones'], 1) }}</td>
                                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">{{ number_format($d['duracion'], 0) }} min</td>
                                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm font-semibold text-primary">{{ $d['recomendado'] }}</td>
                                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">{{ $d['minimo'] }}–{{ $d['maximo'] }}</td>
                                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm">
                                        @if ($d['faltante'] > 0)
                                            <span class="font-semibold text-red-600 dark:text-red-400">Faltan {{ $d['faltante'] }}</span>
                                        @else
                                            <span class="text-secondary">—</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-xs text-secondary" title="Método: {{ $d['metodo'] ?? '—' }}">
                                        {{ $d['origen'] }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="px-6 py-3 text-xs text-secondary border-t border-main">
                    El rango puede incluir 0 por incertidumbre; el mínimo operativo es 1 trabajador.
                </p>
            @endif

            <div class="p-5 border-t border-main">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <h3 class="text-sm font-semibold text-primary">Acierto de la recomendación</h3>
                    <p class="text-xs text-secondary">
                        {{ $saludDotacion['n'] ?? 0 }} / {{ $saludDotacion['minimo'] ?? 28 }} días medidos ·
                        MAE {{ $saludDotacion['mae'] !== null ? number_format($saludDotacion['mae'], 1) : '—' }}
                    </p>
                </div>

                @if (($saludDotacion['demo'] ?? false))
                    <p class="mt-3 rounded-lg bg-amber-50 px-4 py-2 text-xs text-amber-700">
                        Incluye promesas de la historia de demostración; el MAE es sintético.
                    </p>
                @endif

                @if (count($historicoValido) === 0)
                    <p class="mt-3 text-sm text-secondary">Aún no hay días cerrados para comparar.</p>
                @else
                    <div class="mt-3 overflow-x-auto rounded-lg border border-main">
                        <table class="min-w-full divide-y divide-main">
                            <thead class="bg-gray-50 dark:bg-slate-800/50">
                                <tr>
                                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Fecha</th>
                                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Recomendado</th>
                                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Asistentes</th>
                                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Error</th>
                                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Estado</th>
                                </tr>
                            </thead>
                            <tbody class="bg-surface divide-y divide-main">
                                @foreach ($historicoValido as $fila)
                                    @php
                                        $error = (int) $fila['error'];
                                    @endphp
                                    <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                                        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-primary">
                                            {{ \Carbon\Carbon::parse($fila['fecha'])->format('d/m/Y') }}
                                        </td>
                                        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">{{ $fila['recomendado'] }}</td>
                                        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">{{ $fila['asistentes'] }}</td>
                                        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">{{ $error }}</td>
                                        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-xs">
                                            <span class="inline-flex items-center rounded-full px-2 py-0.5 font-medium {{ $error === 0 ? 'bg-green-100 text-green-800' : ($error <= 1 ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-800') }}">
                                                {{ $error === 0 ? 'Exacto' : ($error <= 1 ? 'Dentro del margen' : 'Desvío') }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if ($historicoExcluidos > 0)
                    <p class="mt-3 text-xs text-secondary">
                        {{ $historicoExcluidos }} día(s) excluido(s)
                        @if ($historicoIncompletos > 0)
                            · {{ $historicoIncompletos }} con asistencia sin registrar
                        @endif
                    </p>
                @endif
            </div>
        </div>

        {{-- Transparencia --}}
        <details class="bg-surface border border-main rounded-xl p-5 shadow-sm">
            <summary class="cursor-pointer text-sm font-semibold text-primary">
                Cómo se calcula
            </summary>

            <div class="mt-4 grid gap-3 sm:grid-cols-2 text-sm text-secondary">
                <p><span class="font-medium text-primary">Método:</span> {{ $metodo }}</p>
                <p><span class="font-medium text-primary">Días de historia:</span> {{ $parametros['n_dias'] ?? '—' }}</p>
                <p><span class="font-medium text-primary">MAPE del backtest:</span>
                    {{ isset($parametros['mape']) ? number_format((float) $parametros['mape'], 1).' %' : '—' }}
                </p>
                <p><span class="font-medium text-primary">MAPE del naive:</span>
                    {{ isset($parametros['naive_mape']) ? number_format((float) $parametros['naive_mape'], 1).' %' : '—' }}
                </p>
                @if (isset($parametros['alpha']))
                    <p><span class="font-medium text-primary">α / β / γ / φ:</span>
                        {{ $parametros['alpha'] }} / {{ $parametros['beta'] }} /
                        {{ $parametros['gamma'] }} / {{ $parametros['phi'] }}
                    </p>
                @endif
                <p><span class="font-medium text-primary">Feriados excluidos del ajuste:</span>
                    {{ $parametros['feriados'] ?? 0 }}
                </p>
                <p><span class="font-medium text-primary">Trabajadores:</span>
                    round(atenciones × duración media / (720 min × 0.75)), mínimo 1
                </p>
                <p><span class="font-medium text-primary">Modelo:</span>
                    Holt-Winters semanal con tendencia amortiguada; si no supera al
                    naive estacional, se usa el naive y se declara.
                </p>
            </div>
        </details>

        @php
            $iaPronostico = [
                'serie' => $serie,
                'dias' => array_map(fn ($dia) => $dia->toArray(), $dias),
                'metodo' => $metodo,
            ];
        @endphp
        <script>
            window.iaPronostico = @json($iaPronostico);
        </script>
        @vite(['resources/js/ia/pronostico.js'])
    @endif
</div>
@endsection
