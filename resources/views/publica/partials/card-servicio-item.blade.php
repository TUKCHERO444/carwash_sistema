{{-- Card de servicio real para la página pública. Recibe $servicio (Servicio). --}}
@php
    $imagen = $servicio->imagen;
    $imagenModal = $servicio->imagen;

    // Optimización de entrega sin recortar la foto original.
    if ($imagen && str_starts_with($imagen, 'https://res.cloudinary.com/')) {
        $imagen = str_replace('/image/upload/', '/image/upload/c_scale,w_900,q_auto,f_auto/', $imagen);
    }
    if ($imagenModal && str_starts_with($imagenModal, 'https://res.cloudinary.com/')) {
        $imagenModal = str_replace('/image/upload/', '/image/upload/c_scale,w_1400,q_auto,f_auto/', $imagenModal);
    }

    $numeroWa = $sitio->whatsapp();
    $mensajeWa = 'Hola, quiero información sobre el servicio '.$servicio->nombre
        .' (S/ '.number_format((float) $servicio->precio, 2).').';
    $waUrl = $numeroWa !== ''
        ? 'https://wa.me/'.$numeroWa.'?text='.rawurlencode($mensajeWa)
        : '';

    // Texto de apoyo para la ficha cuando el servicio aún no tiene descripción.
    $descripcionModal = filled($servicio->descripcion)
        ? $servicio->descripcion
        : 'Consulta disponibilidad, tiempos de atención y promociones de este servicio con nuestro equipo.';
@endphp

<article id="servicio-{{ $servicio->id }}" class="group relative flex h-full min-h-[24rem] flex-col items-center justify-center overflow-hidden rounded-2xl p-8 text-center shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-xl sm:p-10" data-cw-anim="up">
    {{-- Fondo: si hay imagen se muestra limpia; si no, degradé de marca. --}}
    <div class="absolute inset-0">
        @if ($imagen)
            <img src="{{ $imagen }}" alt="{{ $servicio->nombre }}"
                 class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
            {{-- Oscurecido neutro solo para legibilidad del texto. --}}
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/95 via-slate-950/55 to-slate-950/15"></div>
        @else
            <div class="absolute inset-0"
                 style="background: linear-gradient(160deg, rgba(7, 91, 138, 0.75) 0%, rgba(11, 38, 56, 0.98) 60%);"></div>
        @endif
    </div>

    @unless ($imagen)
        {{-- Placeholder decorativo solo cuando el servicio no tiene imagen. --}}
        <div data-servicio-placeholder class="absolute inset-0" aria-hidden="true">
            <span class="absolute -right-10 -top-10 h-44 w-44 rounded-full bg-brand-cyan-500/10 blur-2xl transition-colors duration-300 group-hover:bg-brand-cyan-500/25"></span>
            <span class="absolute -bottom-12 -left-12 text-white/10 transition-transform duration-300 group-hover:scale-110">
                @include('publica.partials.icono-servicio', ['icono' => $servicio->icono, 'clase' => 'h-44 w-44 sm:h-52 sm:w-52'])
            </span>
        </div>
    @endunless

    <div class="relative flex flex-col items-center text-center">
        @unless ($imagen)
            <span data-servicio-placeholder class="flex h-16 w-16 items-center justify-center rounded-2xl bg-white/10 text-brand-cyan-400 ring-1 ring-white/20 backdrop-blur-sm transition-colors duration-300 group-hover:bg-brand-cyan-500 group-hover:text-navy-900">
                @include('publica.partials.icono-servicio', ['icono' => $servicio->icono, 'clase' => 'h-8 w-8'])
            </span>
        @endunless

        <h3 @class([
            'text-2xl font-semibold uppercase tracking-wide text-white-cold drop-shadow-sm sm:text-3xl',
            'mt-6' => ! $imagen,
        ])>
            {{ mb_strtoupper($servicio->nombre) }}
        </h3>

        <span class="mt-7 rounded-full bg-brand-cyan-500 px-6 py-3 text-sm font-semibold uppercase text-navy-900 shadow-lg shadow-navy-900/40">
            S/ {{ number_format($servicio->precio, 2) }}
        </span>

        <span class="mt-3 text-[11px] font-semibold uppercase tracking-widest text-white/70 transition-colors duration-300 group-hover:text-brand-cyan-400">
            Ver detalle
        </span>
    </div>

    {{-- Toda la tarjeta abre el modal de detalle. --}}
    <button type="button"
            data-servicio-open
            data-servicio-id="{{ $servicio->id }}"
            aria-haspopup="dialog"
            aria-label="Ver detalle del servicio {{ $servicio->nombre }}"
            data-servicio-nombre="{{ $servicio->nombre }}"
            data-servicio-precio="S/ {{ number_format($servicio->precio, 2) }}"
            data-servicio-descripcion="{{ $descripcionModal }}"
            @if ($imagenModal) data-servicio-imagen="{{ $imagenModal }}" @endif
            data-servicio-whatsapp="{{ $waUrl }}"
            class="absolute inset-0 z-10 cursor-pointer rounded-2xl focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-cyan-500">
        <span class="sr-only">Ver detalle del servicio {{ $servicio->nombre }}</span>
    </button>
</article>
