@php($cuenta = $item->customerLink?->user)
<x-tarjeta-fila :titulo="$item->nombre_completo" :subtitulo="'DNI '.($item->dni ?? '—')">
    <x-slot:badge>
        @include('clientes.partials.estado-cuenta', ['cliente' => $item])
    </x-slot:badge>

    <x-slot:datos>
        <div class="col-span-2">
            <dt class="text-secondary">Correo</dt>
            <dd class="mt-0.5 truncate font-medium text-primary">{{ $cuenta?->email ?? '—' }}</dd>
        </div>
        <div>
            <dt class="text-secondary">Verificación</dt>
            <dd class="mt-0.5 font-medium text-primary">{{ $cuenta?->email_verified_at?->format('d/m/Y') ?? 'Pendiente' }}</dd>
        </div>
        <div>
            <dt class="text-secondary">Último acceso</dt>
            <dd class="mt-0.5 font-medium text-primary">{{ $cuenta?->last_login_at?->format('d/m/Y H:i') ?? '—' }}</dd>
        </div>
        <div>
            <dt class="text-secondary">Google</dt>
            <dd class="mt-0.5 font-medium text-primary">{{ $cuenta?->tieneGoogle() ? 'Sí' : 'No' }}</dd>
        </div>
    </x-slot:datos>

    <x-slot:acciones>
        <a href="{{ route('clientes.edit', $item) }}"
           aria-label="Ver ficha de {{ $item->nombre_completo }}"
           class="inline-flex min-h-11 items-center rounded-lg bg-gray-100 px-3 py-2 text-xs font-medium text-gray-700 dark:bg-slate-800 dark:text-text-primary-dark">
            Ver ficha
        </a>
    </x-slot:acciones>
</x-tarjeta-fila>
