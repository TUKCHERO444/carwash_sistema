@extends('layouts.publica')

@section('titulo', 'Cotiza con nosotros — Carwash El Chinito')

@section('descripcion', 'Cuéntanos qué necesita tu auto y recibe una cotización rápida de Carwash El Chinito. Escríbenos por WhatsApp o desde este formulario.')

@section('content')

    {{-- ============================================================
        1. CABECERA DE PÁGINA (breadcrumb + título + intro)
        El tema de referencia centra el header de página (page__header
        --centered) con el título y una descripción centrada.
    ============================================================ --}}
    <section class="bg-navy-900">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 py-12 sm:py-16 text-center" data-cw-group>
            <nav aria-label="Ruta de navegación" class="text-xs sm:text-sm text-steel-400" data-cw-anim="up">
                <a href="{{ route('inicio') }}" class="hover:text-brand-cyan-400 transition-colors">Inicio</a>
                <span class="mx-2" aria-hidden="true">/</span>
                <span class="text-white-cold" aria-current="page">Cotiza con nosotros</span>
            </nav>
            <h1 class="mt-3 text-3xl sm:text-4xl lg:text-5xl font-semibold uppercase tracking-tight text-white-cold leading-tight" data-cw-anim="up">
                {{ $pagina['cabecera']['h1'] ?? 'Cotiza con nosotros' }}
            </h1>
            <p class="mx-auto mt-4 max-w-3xl text-base sm:text-lg text-navy-100 leading-relaxed" data-cw-anim="up">
                {{ $pagina['cabecera']['intro'] ?? '' }}
            </p>
        </div>
    </section>

    {{-- ============================================================
        2. FORMULARIO DE CONTACTO
        Campos: nombre, celular y mensaje.
        FUTURO: envío real del mensaje (guardar en BD / email / WhatsApp).
    ============================================================ --}}
    <section class="bg-white-cold py-16 sm:py-20">
        <div class="mx-auto max-w-3xl px-4 sm:px-6">
            <div class="rounded-2xl border border-steel-200 bg-white p-6 sm:p-10 shadow-sm" data-cw-anim="up">
                <h2 class="text-2xl sm:text-3xl font-semibold uppercase text-navy-900">{{ $pagina['formulario']['titulo'] ?? 'Cuéntanos sobre tu auto' }}</h2>
                <p class="mt-2 text-base leading-relaxed text-steel-700">
                    {{ $pagina['formulario']['intro'] ?? '' }}
                </p>

                {{-- El formulario valida en el servidor y redirige a WhatsApp con
                     el mensaje redactado. El número se configura en .env. --}}
                <form action="{{ route('publica.cotiza.store') }}" method="post" class="mt-8 space-y-5">
                    @csrf

                    @if (session('error'))
                        <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                            {{ session('error') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                            <p class="font-semibold">Revisa estos datos:</p>
                            <ul class="mt-1 list-inside list-disc space-y-0.5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="contact-form-name" class="label-main mb-1.5">Tu nombre</label>
                            <input id="contact-form-name" type="text" name="nombre" required autocomplete="name" maxlength="100"
                                   value="{{ old('nombre') }}"
                                   placeholder="Ej. Juan Pérez"
                                   @error('nombre') aria-invalid="true" aria-describedby="contact-form-name-error" @enderror
                                   class="w-full rounded-lg border px-4 py-3 text-base focus:outline-none focus:ring-2 focus:ring-brand-blue-700 transition-colors input-main {{ $errors->has('nombre') ? 'input-error' : '' }}">
                            @error('nombre')
                                <p id="contact-form-name-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="contact-form-celular" class="label-main mb-1.5">Celular</label>
                            <input id="contact-form-celular" type="tel" name="celular" required autocomplete="tel" maxlength="20"
                                   value="{{ old('celular') }}"
                                   placeholder="Ej. 953 375 434"
                                   @error('celular') aria-invalid="true" aria-describedby="contact-form-celular-error" @enderror
                                   class="w-full rounded-lg border px-4 py-3 text-base focus:outline-none focus:ring-2 focus:ring-brand-blue-700 transition-colors input-main {{ $errors->has('celular') ? 'input-error' : '' }}">
                            @error('celular')
                                <p id="contact-form-celular-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="contact-form-message" class="label-main mb-1.5">Tu mensaje</label>
                        <textarea id="contact-form-message" name="mensaje" rows="8" required maxlength="2000"
                                  placeholder="Cuéntanos qué servicio buscas, modelo de vehículo, etc."
                                  @error('mensaje') aria-invalid="true" aria-describedby="contact-form-message-error" @enderror
                                  class="w-full rounded-lg border px-4 py-3 text-base focus:outline-none focus:ring-2 focus:ring-brand-blue-700 transition-colors input-main {{ $errors->has('mensaje') ? 'input-error' : '' }}">{{ old('mensaje') }}</textarea>
                        @error('mensaje')
                            <p id="contact-form-message-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="text-center">
                        <button type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-cyan-500 px-10 min-h-14 py-3.5 text-base font-semibold uppercase tracking-wide text-navy-900 hover:bg-brand-cyan-400 transition-colors">
                            <svg aria-hidden="true" class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51l-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347"/>
                            </svg>
                            {{ $pagina['formulario']['boton'] ?? 'Enviar por WhatsApp' }}
                        </button>
                        <p class="mt-3 text-xs text-steel-700">
                            {{ $pagina['formulario']['nota'] ?? '' }}
                            Puedes enviar una solicitud cada {{ config('carwash.cotiza_limite_horas', 12) }} horas.
                        </p>
                    </div>
                </form>
            </div>
        </div>
    </section>

    {{-- ============================================================
        3. UBICACIÓN: dirección en texto + mapa ampliado (Leaflet)
    ============================================================ --}}
    <section class="bg-white-cold pb-16 sm:pb-20">
        <div class="mx-auto max-w-5xl px-4 sm:px-6">
            <div class="rounded-2xl border border-steel-200 bg-white p-6 sm:p-10 shadow-sm" data-cw-anim="up">
                <h2 class="text-2xl sm:text-3xl font-semibold uppercase text-navy-900">Cómo llegar</h2>
                <p class="mt-2 text-base leading-relaxed text-steel-700">
                    {{ $pagina['ubicacion']['intro'] ?? 'Te esperamos en nuestro local. Revisa el mapa para llegar sin vueltas.' }}
                </p>

                <div class="mt-6">
                    @include('publica.partials.mapa', [
                        'variante' => 'contacto',
                        'contacto' => $sitio->ajuste('contacto'),
                    ])
                </div>
            </div>
        </div>
    </section>

    {{-- ============================================================
        4. SELLOS DE CONFIANZA
    ============================================================ --}}
    @include('publica.partials.sellos-confianza')

@endsection