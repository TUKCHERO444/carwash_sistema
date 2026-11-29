{{-- Sellos de confianza (fila de íconos global, encima del footer).
     Acepta $items desde el panel (Portada → Sellos); si no llega, usa los
     cuatro sellos por defecto. --}}
@php
    $sellos = $items ?? [
        ['titulo' => 'Atención al cliente', 'detalle' => 'Resolvemos todas tus dudas', 'icono' => 'chat'],
        ['titulo' => 'Calidad garantizada', 'detalle' => 'Productos de primeras marcas', 'icono' => 'check'],
        ['titulo' => 'Pagos seguros', 'detalle' => 'Efectivo, Yape e Izipay', 'icono' => 'card'],
        ['titulo' => 'Servicio rápido', 'detalle' => 'Tu auto listo en el día', 'icono' => 'clock'],
    ];
@endphp

@if (! empty($sellos))
    <section class="bg-white-cold pb-16 sm:pb-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6" data-cw-group>
                @foreach ($sellos as $sello)
                    <div class="flex h-full items-center gap-5 rounded-2xl bg-white border border-steel-200 p-7 shadow-sm sm:p-8" data-cw-anim="up">
                        <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-brand-blue-50 text-brand-blue-700">
                            @switch($sello['icono'] ?? 'check')
                                @case('chat')
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                                    </svg>
                                    @break
                                @case('card')
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h4m-8 3h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                                    </svg>
                                    @break
                                @case('clock')
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    @break
                                @case('shield')
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                    </svg>
                                    @break
                                @case('sparkles')
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
                                    </svg>
                                    @break
                                @case('wrench')
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03m-2.496 3.03l-8.4 8.4a2.1 2.1 0 01-2.97-2.97l8.4-8.4m2.496 3.03l3.03-2.496m0 0a4.5 4.5 0 006.336-6.336l-3.276 3.276a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 6.336z"/>
                                    </svg>
                                    @break
                                @case('water')
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a7.5 7.5 0 007.5-7.5c0-2.5-1.5-4.5-3-6.5S13.5 3 12 2.25C10.5 3 9 5 7.5 7S4.5 11 4.5 13.5A7.5 7.5 0 0012 21z"/>
                                    </svg>
                                    @break
                                @case('oil')
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 008 10.172V5L7 4z"/>
                                    </svg>
                                    @break
                                @case('car')
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 17h14M6 17l-1-5 2-5h10l2 5-1 5M7 17v2m10-2v2M7 12h10"/>
                                    </svg>
                                    @break
                                @case('star')
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.5l2.3 4.66 5.14.75-3.72 3.63.88 5.12-4.6-2.42-4.6 2.42.88-5.12L3.6 8.91l5.15-.75L11.48 3.5z"/>
                                    </svg>
                                    @break
                                @case('heart')
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 106.364 6.364L12 14.364l1.318-1.682a4.5 4.5 0 10-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                                    </svg>
                                    @break
                                @default
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                            @endswitch
                        </span>
                        <div>
                            <p class="text-base font-semibold text-navy-900">{{ $sello['titulo'] ?? '' }}</p>
                            <p class="mt-1 text-sm text-steel-600">{{ $sello['detalle'] ?? '' }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif
