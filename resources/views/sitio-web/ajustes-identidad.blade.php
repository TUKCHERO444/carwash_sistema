@extends('layouts.app')

@section('content')
@php
    $identidad = $ajustes['identidad'];
    $contacto = $ajustes['contacto'];
    $horario = $ajustes['horario'];
    $faviconPropio = filled($identidad['favicon']) && $identidad['favicon'] !== '/favicon.ico';
@endphp
<div class="p-4 sm:p-6" data-ajustes data-upload-url="{{ route('sitio-web.medios.store') }}">
    <a href="{{ route('sitio-web.index') }}" class="text-xs font-medium text-secondary hover:text-brand-cyan-600">← Mi sitio</a>
    <div class="mt-1">
        <h1 class="text-2xl font-semibold text-primary">Identidad y contacto</h1>
        <p class="mt-1 text-sm text-secondary">Estos datos se usan en la cabecera, el pie, el botón de WhatsApp, el chatbot y los legales.</p>
    </div>

    @if (session('success'))
        <div role="alert" class="mt-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900/40 dark:bg-green-900/20 dark:text-green-200">
            {{ session('success') }}
        </div>
    @endif
    @if ($errors->any())
        <div role="alert" class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900/40 dark:bg-red-900/20 dark:text-red-200">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-2">
        {{-- Identidad --}}
        <form method="POST" action="{{ route('sitio-web.ajustes.guardar', 'identidad') }}" class="rounded-2xl border border-main bg-surface p-5">
            @csrf
            <h2 class="text-lg font-semibold text-primary">Identidad del negocio</h2>
            <p class="mt-1 text-sm text-secondary">Nombre, logo y redes sociales.</p>

            <div class="mt-4 space-y-4">
                <div>
                    <label class="label-main mb-1" for="identidad-nombre">Nombre comercial</label>
                    <input id="identidad-nombre" name="datos[nombre]" value="{{ $identidad['nombre'] }}" maxlength="80" class="input-main w-full rounded-lg border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label-main mb-1" for="identidad-razon">Razón social</label>
                        <input id="identidad-razon" name="datos[razon_social]" value="{{ $identidad['razon_social'] }}" maxlength="120" class="input-main w-full rounded-lg border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="label-main mb-1" for="identidad-ruc">RUC</label>
                        <input id="identidad-ruc" name="datos[ruc]" value="{{ $identidad['ruc'] }}" maxlength="20" class="input-main w-full rounded-lg border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
                <div>
                    <label class="label-main mb-1" for="identidad-tagline">Frase corta</label>
                    <input id="identidad-tagline" name="datos[tagline]" value="{{ $identidad['tagline'] }}" maxlength="60" class="input-main w-full rounded-lg border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <p class="label-main mb-1">Logo</p>
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="flex h-16 w-28 items-center justify-center overflow-hidden rounded-lg border border-main bg-white p-2">
                                <img data-ajuste-preview="logo"
                                     src="{{ $identidad['logo'] }}"
                                     alt="Logo actual"
                                     class="{{ $identidad['logo'] ? '' : 'hidden' }} max-h-full max-w-full object-contain">
                                <span data-ajuste-placeholder="logo"
                                      class="{{ $identidad['logo'] ? 'hidden' : '' }} text-xs text-secondary">Sin logo</span>
                            </span>
                            <div class="min-w-0">
                                <label class="cursor-pointer rounded-lg border border-main px-3 py-1.5 text-xs font-medium text-secondary hover:bg-gray-50 dark:hover:bg-slate-800">
                                    Subir logo
                                    <input type="file" class="sr-only" data-ajuste-archivo data-ajuste-tipo="logo" accept="image/png,image/jpeg,image/webp">
                                </label>
                                <p class="mt-1 text-xs text-secondary" data-ajuste-estado="logo"></p>
                            </div>
                        </div>
                        <input type="hidden" name="datos[logo]" value="{{ $identidad['logo'] }}" data-ajuste-media="logo">
                        <p class="mt-1 text-xs text-secondary">PNG, JPG o WebP · máximo 2 MB · mínimo 100×40 px.</p>
                    </div>
                    <div>
                        <p class="label-main mb-1">Favicon</p>
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center overflow-hidden rounded-lg border border-main bg-white p-1">
                                <img data-ajuste-preview="favicon"
                                     src="{{ $faviconPropio ? $identidad['favicon'] : '' }}"
                                     alt="Favicon actual"
                                     class="{{ $faviconPropio ? '' : 'hidden' }} h-full w-full object-contain">
                                <span data-ajuste-placeholder="favicon"
                                      class="{{ $faviconPropio ? 'hidden' : '' }} text-[9px] font-semibold uppercase text-secondary">ICO</span>
                            </span>
                            <div class="min-w-0">
                                <label class="cursor-pointer rounded-lg border border-main px-3 py-1.5 text-xs font-medium text-secondary hover:bg-gray-50 dark:hover:bg-slate-800">
                                    Subir favicon
                                    <input type="file" class="sr-only" data-ajuste-archivo data-ajuste-tipo="favicon" accept="image/png">
                                </label>
                                <p class="mt-1 text-xs text-secondary" data-ajuste-estado="favicon"></p>
                            </div>
                        </div>
                        <input type="hidden" name="datos[favicon]" value="{{ $identidad['favicon'] }}" data-ajuste-media="favicon">
                        <p class="mt-1 text-xs text-secondary">PNG cuadrado · 32 a 1024 px · máximo 512 KB. Se usa en la pestaña del navegador.</p>
                    </div>
                </div>

                <div>
                    <p class="label-main mb-2">Redes sociales</p>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        @foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'tiktok' => 'TikTok'] as $red => $nombre)
                            <input name="datos[redes][{{ $red }}]" value="{{ $identidad['redes'][$red] ?? '' }}"
                                   placeholder="https://{{ $red }}.com/..." aria-label="{{ $nombre }}"
                                   class="input-main w-full rounded-lg border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="mt-5 flex flex-wrap items-center gap-2">
                <button type="submit" name="accion" value="borrador" class="rounded-lg border border-main px-4 py-2 text-sm font-medium text-secondary hover:bg-gray-50 dark:hover:bg-slate-800">Guardar borrador</button>
                @can('publicar-sitio-web')
                    <button type="submit" name="accion" value="publicar" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Publicar</button>
                @endcan
            </div>
        </form>

        {{-- Contacto --}}
        <form method="POST" action="{{ route('sitio-web.ajustes.guardar', 'contacto') }}" class="rounded-2xl border border-main bg-surface p-5">
            @csrf
            <h2 class="text-lg font-semibold text-primary">Contacto y WhatsApp</h2>
            <p class="mt-1 text-sm text-secondary">Canales de atención y mensajes precargados.</p>

            <div class="mt-4 space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label-main mb-1" for="contacto-telefono">Teléfono</label>
                        <input id="contacto-telefono" name="datos[telefono]" value="{{ $contacto['telefono'] }}" maxlength="30" class="input-main w-full rounded-lg border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="label-main mb-1" for="contacto-email">Correo</label>
                        <input id="contacto-email" type="email" name="datos[email]" value="{{ $contacto['email'] }}" class="input-main w-full rounded-lg border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="label-main mb-1" for="contacto-wa">WhatsApp principal</label>
                        <input id="contacto-wa" name="datos[whatsapp]" value="{{ $contacto['whatsapp'] }}" maxlength="30" class="input-main w-full rounded-lg border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <p class="mt-1 text-xs text-secondary">Con código de país: 51 9XX XXX XXX.</p>
                    </div>
                    <div>
                        <label class="label-main mb-1" for="contacto-wa-cotiza">WhatsApp de cotizaciones</label>
                        <input id="contacto-wa-cotiza" name="datos[whatsapp_cotizacion]" value="{{ $contacto['whatsapp_cotizacion'] }}" maxlength="30" class="input-main w-full rounded-lg border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div>
                    <label class="label-main mb-1" for="contacto-direccion">Dirección</label>
                    <input id="contacto-direccion" name="datos[direccion]" value="{{ $contacto['direccion'] }}" maxlength="160" class="input-main w-full rounded-lg border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="label-main mb-1" for="contacto-mapa">Enlace del mapa</label>
                    <input id="contacto-mapa" name="datos[mapa]" value="{{ $contacto['mapa'] }}" placeholder="https://maps.google.com/..." class="input-main w-full rounded-lg border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <p class="mt-1 text-xs text-secondary">Opcional. Si el enlace incluye coordenadas (p. ej. <code>@-6.77,-79.84</code>), el mapa público de Contacto se centrará allí. La dirección de arriba se muestra encima del mapa.</p>
                </div>

                <div>
                    <label class="label-main mb-1" for="contacto-msg-wa">Mensaje del botón flotante</label>
                    <input id="contacto-msg-wa" name="datos[mensaje_whatsapp]" value="{{ $contacto['mensaje_whatsapp'] }}" maxlength="300" class="input-main w-full rounded-lg border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="label-main mb-1" for="contacto-msg-cotiza">Inicio del mensaje de cotización</label>
                    <input id="contacto-msg-cotiza" name="datos[mensaje_cotizacion]" value="{{ $contacto['mensaje_cotizacion'] }}" maxlength="300" class="input-main w-full rounded-lg border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <p class="mt-1 text-xs text-secondary">Se completa con el nombre del servicio desde la ficha.</p>
                </div>
            </div>

            <div class="mt-5 flex flex-wrap items-center gap-2">
                <button type="submit" name="accion" value="borrador" class="rounded-lg border border-main px-4 py-2 text-sm font-medium text-secondary hover:bg-gray-50 dark:hover:bg-slate-800">Guardar borrador</button>
                @can('publicar-sitio-web')
                    <button type="submit" name="accion" value="publicar" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Publicar</button>
                @endcan
            </div>
        </form>

        {{-- Horario --}}
        <form method="POST" action="{{ route('sitio-web.ajustes.guardar', 'horario') }}" class="rounded-2xl border border-main bg-surface p-5 xl:col-span-2">
            @csrf
            <h2 class="text-lg font-semibold text-primary">Horario de atención</h2>
            <p class="mt-1 text-sm text-secondary">Se usa en la barra superior, el chatbot y los legales.</p>

            <div class="mt-4">
                <label class="label-main mb-1" for="horario-texto">Texto que se muestra</label>
                <input id="horario-texto" name="datos[texto]" value="{{ $horario['texto'] }}" maxlength="200" class="input-main w-full rounded-lg border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                <p class="mt-1 text-xs text-secondary">Déjalo vacío para generarlo automáticamente desde los días.</p>
            </div>

            <div class="mt-4 space-y-2">
                @foreach ($dias as $claveDia => $nombreDia)
                    @php $config = $horario['dias'][$claveDia] ?? ['abierto' => false, 'desde' => '07:00', 'hasta' => '18:00']; @endphp
                    <div class="flex flex-wrap items-center gap-3 rounded-lg border border-main px-3 py-2">
                        <label class="flex min-w-[7rem] items-center gap-2 text-sm font-medium text-primary">
                            <input type="checkbox" name="datos[dias][{{ $claveDia }}][abierto]" value="1"
                                   @checked(! empty($config['abierto']))
                                   class="h-4 w-4 rounded border-main dark:bg-slate-800 text-blue-600 focus:ring-blue-500">
                            {{ $nombreDia }}
                        </label>
                        <label class="flex items-center gap-2 text-xs text-secondary">
                            Desde
                            <input type="time" name="datos[dias][{{ $claveDia }}][desde]" value="{{ $config['desde'] }}" class="input-main rounded-lg border px-2 py-1 text-sm">
                        </label>
                        <label class="flex items-center gap-2 text-xs text-secondary">
                            Hasta
                            <input type="time" name="datos[dias][{{ $claveDia }}][hasta]" value="{{ $config['hasta'] }}" class="input-main rounded-lg border px-2 py-1 text-sm">
                        </label>
                    </div>
                @endforeach
            </div>

            <div class="mt-5 flex flex-wrap items-center gap-2">
                <button type="submit" name="accion" value="borrador" class="rounded-lg border border-main px-4 py-2 text-sm font-medium text-secondary hover:bg-gray-50 dark:hover:bg-slate-800">Guardar borrador</button>
                @can('publicar-sitio-web')
                    <button type="submit" name="accion" value="publicar" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Publicar</button>
                @endcan
            </div>
        </form>
    </div>
</div>
@endsection

@vite('resources/js/sitio-web/ajustes.js')
