@if($caja && $puedeRegistrarEgreso)
@php
    $saldoDisponible = (float) (($resumen['balance_final'] ?? null)
        ?? (($caja->monto_inicial ?? 0) + ($resumen['total_ingresos'] ?? 0) - ($resumen['total_egresos'] ?? 0)));
    $mostrarTrabajador = old('categoria') === 'pago_trabajador';
@endphp
<x-modal id="modal-registrar-egreso" title="Registrar egreso manual" subtitle="Registra una salida de dinero de la caja activa." :open="session()->hasOldInput('monto') || session()->hasOldInput('descripcion')">
    <x-slot:icon>
        <svg class="h-5 w-5 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v12m0 0l-4-4m4 4l4-4M4 20h16"/>
        </svg>
    </x-slot:icon>
    <form action="{{ route('caja.egresos.store') }}" method="POST" id="form-registrar-egreso">
        @csrf
        <div class="space-y-5 px-6 pb-6 pt-2">
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-main bg-gray-50 p-4 dark:bg-slate-800/50">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-secondary">Saldo disponible en caja</p>
                    <p class="mt-1 font-mono text-xl font-bold text-primary">S/ {{ number_format($saldoDisponible, 2) }}</p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700 dark:bg-green-900/30 dark:text-green-400">
                    <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                    Caja abierta
                </span>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="monto" class="label-main mb-1.5">
                        Monto <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm font-medium text-gray-500 dark:text-text-secondary-dark">S/</span>
                        <input type="number" step="0.01" min="0.01" max="99999999.99" name="monto" id="monto" required value="{{ old('monto') }}"
                               class="input-main w-full rounded-lg border py-2.5 pl-10 pr-3 text-sm font-semibold shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                               placeholder="0.00">
                    </div>
                    @error('monto')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="categoria" class="label-main mb-1.5">
                        Categoría <span class="text-red-500">*</span>
                    </label>
                    <select name="categoria" id="categoria" required
                            class="input-main w-full rounded-lg border px-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Seleccione…</option>
                        @foreach($categoriasGasto as $valor => $etiqueta)
                            <option value="{{ $valor }}" {{ old('categoria') === (string) $valor ? 'selected' : '' }}>{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                    @error('categoria')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="descripcion" class="label-main mb-1.5">
                    Descripción <span class="text-red-500">*</span>
                </label>
                <input type="text" name="descripcion" id="descripcion" required maxlength="500" value="{{ old('descripcion') }}"
                       class="input-main w-full rounded-lg border px-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                       placeholder="Ej. Productos de limpieza">
                <p class="mt-1.5 text-xs text-secondary">
                    Explica el motivo del gasto. Las compras de mercadería para inventario se registran en
                    <a href="{{ route('compras.index') }}" class="font-medium text-blue-600 hover:underline dark:text-blue-400">Compras</a>.
                </p>
                @error('descripcion')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div data-egreso-pagos-grid class="grid grid-cols-1 gap-4 {{ $mostrarTrabajador ? 'sm:grid-cols-2' : 'sm:grid-cols-1' }}">
                <div data-egreso-trabajador class="{{ $mostrarTrabajador ? '' : 'hidden' }}">
                    <label for="trabajador_id" class="label-main mb-1.5">
                        Trabajador <span class="text-red-500">*</span>
                    </label>
                    <select name="trabajador_id" id="trabajador_id" {{ $mostrarTrabajador ? 'required' : 'disabled' }}
                            class="input-main w-full rounded-lg border px-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Ninguno</option>
                        @foreach($trabajadores as $trabajador)
                            <option value="{{ $trabajador->id }}" {{ (string) old('trabajador_id') === (string) $trabajador->id ? 'selected' : '' }}>{{ $trabajador->nombre_completo }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-secondary">Beneficiario del pago.</p>
                    @error('trabajador_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="tipo_pago" class="label-main mb-1.5">
                        Tipo de pago <span class="text-red-500">*</span>
                    </label>
                    <select name="tipo_pago" id="tipo_pago" required
                            class="input-main w-full rounded-lg border px-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="efectivo" {{ old('tipo_pago', 'efectivo') === 'efectivo' ? 'selected' : '' }}>Efectivo</option>
                        <option value="yape" {{ old('tipo_pago') === 'yape' ? 'selected' : '' }}>Yape</option>
                    </select>
                </div>
            </div>

            <div class="rounded-lg border border-blue-100 bg-blue-50/70 p-3 text-xs text-blue-900 dark:border-blue-900/40 dark:bg-blue-900/10 dark:text-blue-200">
                <div class="flex gap-2">
                    <svg class="h-4 w-4 shrink-0 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <p>El egreso se descuenta del saldo de la caja activa y queda registrado en el historial de movimientos.</p>
                </div>
            </div>
        </div>
    </form>
    <x-slot:footer>
        <button type="submit" form="form-registrar-egreso" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors sm:ml-3">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v12m0 0l-4-4m4 4l4-4"/>
            </svg>
            Registrar egreso
        </button>
        <button type="button" data-modal-close class="mt-3 sm:mt-0 w-full sm:w-auto inline-flex justify-center rounded-lg border border-main bg-surface px-4 py-2.5 text-sm font-medium text-secondary hover:text-primary hover:bg-gray-50 dark:hover:bg-slate-700 transition-colors">
            Cancelar
        </button>
    </x-slot:footer>
</x-modal>
@endif
