@foreach($cuentas as $cliente)
    @php($cuenta = $cliente->customerLink?->user)
    <tr class="transition-colors hover:bg-gray-50 dark:hover:bg-slate-800/50">
        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap">
            <p class="text-sm font-medium text-primary">{{ $cliente->nombre_completo }}</p>
            <p class="mt-0.5 text-xs text-secondary">DNI {{ $cliente->dni ?? '—' }}</p>
        </td>
        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">
            {{ $cuenta?->email ?? '—' }}
        </td>
        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm">
            @include('clientes.partials.estado-cuenta', ['cliente' => $cliente])
        </td>
        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">
            {{ $cuenta?->email_verified_at?->format('d/m/Y') ?? 'Pendiente' }}
        </td>
        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">
            {{ $cuenta?->last_login_at?->format('d/m/Y H:i') ?? '—' }}
        </td>
        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">
            {{ $cuenta?->tieneGoogle() ? 'Sí' : 'No' }}
        </td>
        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm">
            <a href="{{ route('clientes.edit', $cliente) }}"
               aria-label="Ver ficha de {{ $cliente->nombre_completo }}"
               class="inline-flex items-center gap-1 rounded-lg bg-gray-100 px-3 py-1.5 text-xs font-medium text-gray-700 transition-colors hover:bg-gray-200 dark:bg-slate-800 dark:text-text-primary-dark dark:hover:bg-slate-700">
                Ver ficha
            </a>
        </td>
    </tr>
@endforeach
