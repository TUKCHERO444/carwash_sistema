<section class="bg-white-cold py-14">
    <div class="mx-auto max-w-7xl px-4 sm:px-6">
        <h2 class="text-center text-sm sm:text-base font-semibold uppercase tracking-widest text-steel-700" data-cw-anim="fade">
            {{ $datos['titulo'] ?? '' }}
        </h2>
        @include('publica.partials.grilla-marcas', ['marcas' => $marcas])
    </div>
</section>
