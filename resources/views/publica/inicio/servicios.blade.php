<section id="servicios" class="bg-white-cold pt-4 pb-20 sm:pt-6 sm:pb-24">
    <div class="mx-auto max-w-7xl px-4 sm:px-6">
        <div class="mx-auto max-w-2xl text-center" data-cw-group>
            @if (filled($datos['eyebrow'] ?? null))
                <span class="text-sm font-semibold uppercase tracking-widest text-brand-blue-700" data-cw-anim="up">{{ $datos['eyebrow'] }}</span>
            @endif
            <h2 class="mt-3 text-3xl sm:text-4xl font-semibold uppercase text-navy-900" data-cw-anim="up">{{ $datos['titulo'] ?? '' }}</h2>
            @if (filled($datos['intro'] ?? null))
                <p class="mt-4 text-base leading-relaxed text-steel-700" data-cw-anim="up">{{ $datos['intro'] }}</p>
            @endif
        </div>

        {{-- Laterales al 85% de su ancho original; ese 30% pasa a la card central. --}}
        <div class="mt-12 grid grid-cols-1 md:grid-cols-[0.85fr_1.3fr_0.85fr] gap-6" data-cw-group>
            @forelse ($servicios as $servicio)
                @php
                    $imagenServicio = $sitio->imagen($servicio->imagen);
                @endphp
                <a href="{{ route('publica.servicios') }}"
                   class="group relative flex h-full flex-col items-start justify-end overflow-hidden rounded-2xl p-8 text-left shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-xl" data-cw-anim="up">
                    {{-- Fondo: imagen limpia o degradé de marca si no hay foto. --}}
                    <div class="absolute inset-0">
                        @if ($imagenServicio)
                            <img data-servicio-imagen src="{{ $imagenServicio }}" alt="{{ $servicio->nombre }}"
                                 class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/95 via-slate-950/55 to-slate-950/15"></div>
                        @else
                            <div class="absolute inset-0"
                                 style="background: linear-gradient(160deg, rgba(7, 91, 138, 0.75) 0%, rgba(11, 38, 56, 0.98) 60%);"></div>
                            <span data-servicio-placeholder class="absolute -right-10 -top-10 h-44 w-44 rounded-full bg-brand-cyan-500/10 blur-2xl transition-colors duration-300 group-hover:bg-brand-cyan-500/25" aria-hidden="true"></span>
                        @endif
                    </div>

                    <div class="relative flex w-full flex-col">
                        <h3 class="text-xl font-semibold uppercase tracking-wide text-white-cold drop-shadow-sm sm:text-2xl">
                            {{ mb_strtoupper($servicio->nombre) }}
                        </h3>
                        <p class="mt-3 text-sm leading-relaxed text-navy-100">
                            {{ $servicio->descripcion }}
                        </p>

                        <span class="mt-6 inline-flex items-center gap-2 self-start rounded-lg bg-white px-6 py-3 text-sm font-semibold uppercase text-navy-900 shadow-lg shadow-navy-900/40 transition-colors duration-300 group-hover:bg-brand-cyan-500">
                            VER MÁS
                            <svg class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                            </svg>
                        </span>
                    </div>
                </a>
            @empty
                <div class="col-span-full rounded-2xl border border-dashed border-steel-300 bg-white p-10 text-center text-steel-500">
                    Aún no tenemos servicios disponibles.
                </div>
            @endforelse
        </div>
    </div>
</section>
