{{--
    Card de producto grande (sección de productos por categoría).
    Props:
      - $producto  : App\Models\Producto con marca cargada.
      - $categoria : (opcional) Categoria; si no se pasa se usa la del producto.
      - $junta     : (opcional, bool) true si va dentro de una tabla junta
                     (sin borde/redondeo propios para unirse a la celda).
    Enlaza al detalle público del producto.
--}}
@php
    $agotado = (int) $producto->stock <= 0;
    $junta = $junta ?? false;
    $categoriaEnlace = $categoria ?? $producto->categoria;
    $rutaDetalle = $categoriaEnlace
        ? route('publica.productos.detalle', ['categoria' => $categoriaEnlace, 'producto' => $producto])
        : route('publica.productos');
@endphp

<article class="group relative {{ $junta ? 'h-full bg-white' : 'rounded-2xl border border-steel-200 bg-white shadow-sm' }} flex flex-col overflow-hidden transition-shadow hover:shadow-md" data-cw-anim="{{ $junta ? 'fade' : 'up' }}">
    {{-- Imagen del producto (o placeholder si no tiene foto). --}}
    <a href="{{ $rutaDetalle }}" class="relative aspect-[4/5] overflow-hidden bg-navy-800">
        @if ($producto->fotoUrl)
            <img src="{{ $producto->fotoUrl }}" alt="{{ $producto->nombre }}"
                 class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105" loading="lazy">
        @else
            <span class="flex h-full w-full items-center justify-center text-navy-600">
                <svg aria-hidden="true" class="h-16 w-16" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
            </span>
        @endif

        {{-- Sello de agotado sobre la imagen. --}}
        @if ($agotado)
            <span class="absolute inset-0 flex items-center justify-center bg-navy-900/55">
                <span class="rounded-full bg-white px-4 py-1.5 text-xs font-semibold uppercase tracking-widest text-red-600">Agotado</span>
            </span>
        @endif
    </a>

    {{-- Agregar rápido al carrito (1 unidad, hover en escritorio). --}}
    @if (! $agotado)
        <form action="{{ route('cuenta.carrito.agregar') }}" method="POST" data-carrito
              class="absolute top-2 right-2 opacity-0 transition-opacity group-hover:opacity-100 group-focus-within:opacity-100 max-sm:opacity-100">
            @csrf
            <input type="hidden" name="producto_id" value="{{ $producto->id }}">
            <input type="hidden" name="cantidad" value="1">
            <button type="submit" title="Agregar al carrito" aria-label="Agregar al carrito"
                    class="flex h-10 w-10 items-center justify-center rounded-full bg-brand-cyan-500 text-navy-900 shadow-md transition-colors hover:bg-brand-cyan-400">
                <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" d="M12 5v14M5 12h14"/>
                </svg>
            </button>
        </form>
    @endif

    {{-- Información de la card. --}}
    <div class="flex flex-1 flex-col gap-2 p-3">
        <div class="flex items-center justify-between gap-2">
            @if ($producto->marca)
                <span class="text-xs font-semibold uppercase tracking-widest text-brand-blue-700">{{ mb_strtoupper($producto->marca->nombre) }}</span>
            @else
                <span class="flex-1"></span>
            @endif
            <p class="text-xs font-medium {{ $agotado ? 'text-red-600' : 'text-green-600' }}">
                <span aria-hidden="true" class="inline-block h-1.5 w-1.5 rounded-full bg-current mr-1"></span>
                {{ $agotado
                    ? 'Sin stock disponible'
                    : 'Disponible · '.max(0, (int) $producto->stock).(max(0, (int) $producto->stock) === 1 ? ' unidad' : ' unidades') }}
            </p>
        </div>
        <a href="{{ $rutaDetalle }}" class="text-lg font-semibold leading-snug text-navy-900 line-clamp-2 transition-colors hover:text-brand-blue-700">{{ mayusculas($producto->nombre) }}</a>
        <p class="mt-auto pt-1 text-2xl font-semibold text-navy-900">
            {{ is_null($producto->precio_venta) ? '-' : 'S/ '.number_format((float) $producto->precio_venta, 2, '.', '') }}
        </p>
        <a href="{{ $rutaDetalle }}"
           class="mt-2 inline-flex items-center justify-center gap-1.5 rounded-xl bg-brand-cyan-500 px-4 py-2.5 text-sm font-semibold uppercase tracking-wide text-navy-900 transition-colors hover:bg-brand-cyan-400">
            VER DETALLE
            <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
            </svg>
        </a>
    </div>
</article>