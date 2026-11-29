@extends('layouts.publica')

@section('titulo', 'Servicios — Carwash El Chinito')

@section('descripcion', 'Lavado especializado, detailing, cambio de aceite, PPF y polarizados. Conoce todos los servicios de Carwash El Chinito.')

@section('content')

    {{-- ============================================================
        1. CABECERA DE PÁGINA (breadcrumb + título)
    ============================================================ --}}
    <section class="bg-navy-900">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 py-12 sm:py-16 text-center" data-cw-group>
            <nav aria-label="Ruta de navegación" class="text-xs sm:text-sm text-steel-400" data-cw-anim="up">
                <a href="{{ route('inicio') }}" class="hover:text-brand-cyan-400 transition-colors">Inicio</a>
                <span class="mx-2" aria-hidden="true">/</span>
                <span class="text-white-cold" aria-current="page">Servicios</span>
            </nav>
            <h1 class="mt-3 text-3xl sm:text-4xl lg:text-5xl font-semibold uppercase tracking-tight text-white-cold leading-tight" data-cw-anim="up">
                {{ $pagina['cabecera']['h1'] ?? 'Nuestros servicios' }}
            </h1>
            <p class="mx-auto mt-4 max-w-2xl text-base sm:text-lg text-navy-100 leading-relaxed" data-cw-anim="up">
                {{ $pagina['cabecera']['intro'] ?? '' }}
            </p>
        </div>
    </section>

    {{-- ============================================================
        2. GRID DE SERVICIOS REALES (servicios activos del panel)
    ============================================================ --}}
    <section class="bg-white-cold py-16 sm:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6">
            <div class="mx-auto max-w-2xl text-center" data-cw-group>
                <span class="text-sm font-semibold uppercase tracking-widest text-brand-blue-700" data-cw-anim="up">{{ $pagina['seccion']['eyebrow'] ?? 'Servicios' }}</span>
                <h2 class="mt-3 text-3xl sm:text-4xl font-semibold uppercase text-navy-900" data-cw-anim="up">
                    {{ $pagina['seccion']['titulo'] ?? '' }}
                </h2>
                <p class="mt-4 text-base leading-relaxed text-steel-700" data-cw-anim="up">
                    {{ $pagina['seccion']['intro'] ?? '' }}
                </p>
            </div>

            <div class="mt-12 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3" data-cw-group>
                @forelse ($servicios as $servicio)
                    @include('publica.partials.card-servicio-item', ['servicio' => $servicio])
                @empty
                    <div class="col-span-full rounded-2xl border border-dashed border-steel-300 bg-white p-10 text-center text-steel-500">
                        {{ $pagina['vacio'] ?? 'Aún no tenemos servicios disponibles.' }}
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    {{-- ============================================================
        3. CALCULADORA PÚBLICA DE TIEMPO DE ATENCIÓN (IA)
    ============================================================ --}}
    @if (config('ia.activo'))
        @include('publica.partials.calculadora-tiempo', ['serviciosWeb' => $servicios, 'tiposVehiculo' => $tiposVehiculo])
    @endif

    {{-- ============================================================
        4. SELLOS DE CONFIANZA
    ============================================================ --}}
    @include('publica.partials.sellos-confianza')

    {{-- Modal único de detalle de servicio (imagen + información + WhatsApp). --}}
    @include('publica.partials.modal-servicio')
    @vite('resources/js/publica/servicios-modal.js')

    @if (config('ia.activo'))
        {{-- Datos de inicialización (solo datos) y módulo de la calculadora. --}}
        @php
            $iaCalculadora = [
                'url' => route('ia.tiempo-estimado'),
                'maxServicios' => (int) config('ia.publico.max_servicios', 6),
            ];
        @endphp
        <script>
            window.iaCalculadora = @json($iaCalculadora);
        </script>
        @vite(['resources/js/ia/tiempo-estimado.js'])
    @endif

@endsection