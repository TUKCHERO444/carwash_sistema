@php
    $index = $index ?? 0;
    $tipoActual = (string) ($pago['tipo_pago'] ?? 'efectivo');
    $montoActual = $pago['monto'] ?? '';
@endphp
<div data-pago-fila class="grid grid-cols-12 gap-2 items-end">
    <label class="col-span-12 sm:col-span-6 block">
        <span class="label-main mb-1 block">Medio de pago</span>
        <select name="pagos[{{ $index }}][tipo_pago]" data-pago-tipo
                class="input-main w-full rounded-lg border px-3 py-2 text-sm">
            @foreach(\App\Models\CompraPago::TIPOS as $valor => $etiqueta)
                <option value="{{ $valor }}" {{ $tipoActual === (string) $valor ? 'selected' : '' }}>{{ $etiqueta }}</option>
            @endforeach
        </select>
    </label>
    <label class="col-span-9 sm:col-span-5 block">
        <span class="label-main mb-1 block">Monto</span>
        <span class="relative block">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm font-medium text-gray-500 dark:text-text-secondary-dark">S/</span>
            <input type="number" step="0.01" min="0.01" max="99999999.99"
                   name="pagos[{{ $index }}][monto]" data-pago-monto
                   value="{{ $montoActual }}"
                   class="input-main w-full rounded-lg border py-2 pl-9 pr-3 text-sm"
                   placeholder="0.00" required>
        </span>
    </label>
    <div class="col-span-3 sm:col-span-1">
        <button type="button" data-quitar-pago
                class="w-full inline-flex items-center justify-center rounded-lg border border-main bg-surface px-2 py-2 text-sm text-secondary hover:text-red-600 hover:border-red-300 transition-colors"
                aria-label="Quitar medio de pago">
            ×
        </button>
    </div>
</div>
