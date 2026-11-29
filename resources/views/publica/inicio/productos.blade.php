<section class="bg-white-cold py-16 sm:py-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4" data-cw-anim="up">
            <div>
                @if (filled($datos['eyebrow'] ?? null))
                    <span class="text-sm font-semibold uppercase tracking-widest text-brand-blue-700">{{ $datos['eyebrow'] }}</span>
                @endif
                <h2 class="mt-3 text-3xl sm:text-4xl font-semibold uppercase text-navy-900">{{ $datos['titulo'] ?? '' }}</h2>
            </div>
            <a href="{{ route('publica.productos') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-blue-700 hover:text-brand-cyan-600 transition-colors">
                VER TODOS LOS PRODUCTOS
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                </svg>
            </a>
        </div>

        {{-- Fila única de 6 cards compactas (grid hasta 6 columnas) --}}
        <div class="mt-10 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4 sm:gap-5" data-cw-group>
            @forelse ($productos as $producto)
                @include('publica.partials.card-producto-pequena', ['producto' => $producto])
            @empty
                <div class="col-span-full rounded-2xl border border-dashed border-steel-300 bg-white p-10 text-center text-steel-500">
                    Próximamente: productos disponibles para tu auto.
                </div>
            @endforelse
        </div>
    </div>
</section>
