@extends('layouts.app')

@section('content')
@php($identidadBloqueada = $lavado->estado !== 'pendiente')
<div class="p-4 sm:p-6">

    {{-- Flash messages --}}
    @if(session('success'))
        <div role="alert" class="mb-4 px-4 py-3 rounded-lg bg-green-100 text-green-800 border border-green-200 text-sm">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div role="alert" class="mb-4 px-4 py-3 rounded-lg bg-red-100 text-red-800 border border-red-200 text-sm">
            {{ session('error') }}
        </div>
    @endif

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-6">
        <h1 class="text-2xl font-semibold text-gray-800 dark:text-text-primary-dark">Editar Lavado</h1>
        <a href="{{ route('lavados.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Volver
        </a>
    </div>

    @if($identidadBloqueada)
        <div class="mb-4 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-800 dark:bg-amber-900/20 dark:text-amber-300">
            Este ticket ya está confirmado. Los datos del cliente y del vehículo no se pueden modificar aquí.
            Para corregirlos, use <strong>Clientes</strong> o <strong>Vehículos</strong>.
        </div>
    @else
        <div class="mb-4 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800 dark:border-blue-800 dark:bg-blue-900/20 dark:text-blue-300">
            Mientras el ticket esté pendiente puede corregir los datos del cliente y del vehículo.
            Al confirmarlo quedarán bloqueados.
        </div>
    @endif

    {{-- Form container --}}
    <div class="bg-surface rounded-lg border border-main p-6">
        <form id="form-lavado" action="{{ route('lavados.update', $lavado) }}" method="POST" enctype="multipart/form-data" novalidate>
            @csrf
            @method('PUT')

            {{-- Validation error for servicios --}}
            @error('servicios')
                <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-400 text-sm text-red-600">
                    {{ $message }}
                </div>
            @enderror

            {{-- Errores de validación sin campo propio (p. ej. servicios.1.servicio_id) --}}
            @include('partials.errores-validacion', ['excluir' => ['servicios', 'tipo_vehiculo_id', 'nivel_suciedad', 'placa', 'nombre', 'dni', 'telefono', 'fecha', 'foto', 'trabajadores_ids', 'precio', 'total', 'metodo_pago', 'pagos']])

            {{-- ── Vehículo ── --}}
            <div class="mb-5">
                <label for="tipo_vehiculo_id" class="label-main mb-1">
                    Vehículo <span class="text-red-500">*</span>
                </label>
                <select
                    id="tipo_vehiculo_id"
                    name="tipo_vehiculo_id"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('tipo_vehiculo_id') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                >
                    <option value="" data-precio="0">-- Seleccione un vehículo --</option>
                    @foreach($tiposVehiculo as $tipoVehiculo)
                        <option
                            value="{{ $tipoVehiculo->id }}"
                            data-precio="{{ $tipoVehiculo->precio }}"
                            {{ old('tipo_vehiculo_id', $lavado->tipo_vehiculo_id) == $tipoVehiculo->id ? 'selected' : '' }}
                        >
                            {{ $tipoVehiculo->nombre }} — S/ {{ number_format($tipoVehiculo->precio, 2) }}
                        </option>
                    @endforeach
                </select>
                @error('tipo_vehiculo_id')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- ── Nivel de suciedad ── --}}
            <div class="mb-5">
                <label for="nivel_suciedad" class="label-main mb-1">
                    Nivel de suciedad <span class="text-red-500">*</span>
                </label>
                <select
                    id="nivel_suciedad"
                    name="nivel_suciedad"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('nivel_suciedad') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                >
                    @foreach (\App\Models\Lavado::SUCIEDAD as $valor => $etiqueta)
                        <option value="{{ $valor }}" {{ old('nivel_suciedad', $lavado->nivel_suciedad ?? 'normal') === $valor ? 'selected' : '' }}>
                            {{ $etiqueta }}
                        </option>
                    @endforeach
                </select>
                @error('nivel_suciedad')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- ── Placa ── --}}
            <div class="mb-5">
                <label for="placa" class="label-main mb-1">
                    Placa <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    id="placa"
                    name="placa"
                    required
                    maxlength="7"
                    data-filter="alphanumeric"
                    @if($identidadBloqueada) readonly @endif
                    value="{{ old('placa', $lavado->vehiculo->placa ?? '') }}"
                    placeholder="Ej: ABC-123"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('placa') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                >
                @error('placa')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Opciones de búsqueda de placa --}}
            @if(! $identidadBloqueada)
            <div id="placa-opciones" class="hidden mb-5">
                <div id="placa-estado" class="mb-2"></div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" id="btn-buscar-cliente" disabled
                            class="inline-flex items-center gap-1 px-3 py-1.5 bg-blue-600 text-white text-xs font-medium rounded-lg hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                        Buscar cliente
                    </button>
                    <button type="button" id="btn-consultar-placa-api" disabled
                            class="inline-flex items-center gap-1 px-3 py-1.5 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-xs font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                        Consultar datos (API)
                    </button>
                    <button type="button" id="btn-continuar-registro" disabled
                            class="inline-flex items-center gap-1 px-3 py-1.5 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-xs font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                        Continuar registro
                    </button>
                </div>
                <p class="mt-1 text-xs text-secondary">Busque el cliente por placa para autocompletar, o registre los datos manualmente.</p>
            </div>
            @endif

            {{-- ── Nombre ── --}}
            <div class="mb-5">
                <label for="nombre" class="label-main mb-1">
                    Nombre <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    id="nombre"
                    name="nombre"
                    data-filter="letters"
                    maxlength="50"
                    required
                    @if($identidadBloqueada) readonly @endif
                    value="{{ old('nombre', $lavado->cliente->nombre ?? '') }}"
                    placeholder="Nombre del cliente"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('nombre') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                >
                @error('nombre')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- ── Apellidos ── --}}
            @foreach (['apellido_paterno' => 'Apellido paterno', 'apellido_materno' => 'Apellido materno'] as $campo => $etiqueta)
                <div class="mb-5">
                    <label for="{{ $campo }}" class="label-main mb-1">
                        {{ $etiqueta }} <span class="text-secondary font-normal">(opcional)</span>
                    </label>
                    <input
                        type="text"
                        id="{{ $campo }}"
                        name="{{ $campo }}"
                        data-filter="letters"
                        maxlength="50"
                        @if($identidadBloqueada) readonly @endif
                        value="{{ old($campo, $lavado->cliente->{$campo} ?? '') }}"
                        placeholder="{{ $etiqueta }} del cliente"
                        class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                               {{ $errors->has($campo) ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                    >
                    @error($campo)
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach

            {{-- ── DNI ── --}}
            <div class="mb-5">
                <label for="dni" class="label-main mb-1">
                    DNI <span class="text-secondary font-normal">(opcional)</span>
                </label>
                <input
                    type="text"
                    id="dni"
                    name="dni"
                    data-filter="digits"
                    data-length="8"
                    maxlength="8"
                    @if($identidadBloqueada) readonly @endif
                    value="{{ old('dni', $lavado->cliente->dni ?? '') }}"
                    placeholder="DNI del cliente"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('dni') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                >
                @error('dni')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
                @if(! $identidadBloqueada)
                    <button type="button" id="btn-consultar-dni"
                            class="mt-2 inline-flex items-center gap-1 rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-medium text-white transition-colors hover:bg-blue-700">
                        <span id="label-consultar-dni">Buscar cliente por DNI</span>
                    </button>
                    <p id="dni-estado" class="mt-1 hidden text-xs text-secondary"></p>
                @endif
            </div>

            {{-- ── Teléfono ── --}}
            <div class="mb-5">
                <label for="telefono" class="label-main mb-1">
                    Teléfono <span class="text-secondary font-normal">(opcional)</span>
                </label>
                <input
                    type="text"
                    id="telefono"
                    name="telefono"
                    data-filter="digits"
                    data-length="9"
                    maxlength="9"
                    @if($identidadBloqueada) readonly @endif
                    value="{{ old('telefono', $lavado->cliente->telefono ?? '') }}"
                    placeholder="Teléfono del cliente"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('telefono') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                >
                @error('telefono')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- ── Resumen del Cliente ── --}}
            <div id="cliente-summary-container" class="mb-5 hidden">
            </div>

            {{-- ── Fecha ── --}}
            <div class="mb-5">
                <label for="fecha" class="label-main mb-1">
                    Fecha <span class="text-red-500">*</span>
                </label>
                <input
                    type="date"
                    id="fecha"
                    name="fecha"
                    required
                    readonly
                    value="{{ old('fecha', $lavado->fecha ? $lavado->fecha->format('Y-m-d') : date('Y-m-d')) }}"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main bg-slate-50 dark:bg-slate-800/50 cursor-not-allowed
                           {{ $errors->has('fecha') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                >
                @error('fecha')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- ── Foto ── --}}
            <div class="mb-5">
                <label for="foto" class="label-main mb-1">
                    Foto del vehículo <span class="text-secondary font-normal">(opcional)</span>
                </label>

                @if($lavado->foto)
                    <div class="mb-3">
                        <p class="text-xs text-secondary mb-1">Foto actual:</p>
                            <img
                                id="foto-current"
                                src="{{ $lavado->foto_url }}"
                                alt="Foto actual del vehículo"
                                class="rounded-lg max-h-48 object-cover border border-main"
                            >
                        <p class="mt-1 text-xs text-secondary">Sube una nueva imagen para reemplazarla.</p>
                    </div>
                @endif

                <input
                    type="file"
                    id="foto"
                    name="foto"
                    accept="image/*"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('foto') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                >
                @error('foto')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
                <img id="foto-preview" src="" alt="Vista previa" class="hidden mt-3 rounded-lg max-h-48 object-cover border border-main">
            </div>

            {{-- ── Trabajadores ── --}}
            <x-selector-trabajadores
                :trabajadores="$trabajadores"
                :sin-asistencia="$trabajadoresSinAsistencia"
                :seleccionados="old('trabajadores_ids', $lavado->trabajadores->pluck('id')->all())"
            />

            {{-- ── Búsqueda de servicios ── --}}
            <div class="mb-6">
                <label for="buscar-servicio" class="label-main mb-1">
                    Buscar servicio
                </label>
                <div class="relative">
                    <input
                        type="text"
                        id="buscar-servicio"
                        autocomplete="off"
                        placeholder="Escribe el nombre del servicio..."
                        class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main"
                    >
                    <div id="resultados-busqueda"
                         class="hidden absolute z-10 w-full mt-1 bg-surface border border-main rounded-lg shadow-lg max-h-60 overflow-y-auto">
                    </div>
                </div>
            </div>

            {{-- ── Tabla de servicios ── --}}
            <div class="mb-6 overflow-x-auto">
                <table class="min-w-full divide-y divide-main">
                    <thead class="bg-gray-50 dark:bg-slate-800/50">
                        <tr>
                            <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Servicio</th>
                            <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Precio</th>
                            <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Cantidad</th>
                            <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Eliminar</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-servicios" class="bg-surface divide-y divide-main">
                        {{-- Rows rendered by JS --}}
                    </tbody>
                </table>
            </div>

            {{-- ── Sección de totales ── --}}
            <div class="mb-6 max-w-sm space-y-4">

                {{-- Precio (readonly) --}}
                <div>
                    <label for="precio" class="label-main mb-1">Precio</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-secondary">S/</span>
                        <input
                            type="number"
                            id="precio"
                            name="precio"
                            step="0.01"
                            max="99999999.99"
                            readonly
                            value="{{ old('precio', number_format($lavado->precio, 2, '.', '')) }}"
                            class="w-full pl-8 pr-3 py-2 border rounded-lg text-sm focus:outline-none input-main bg-slate-50 dark:bg-slate-800/50"
                        >
                    </div>
                    @error('precio')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Toggle descuento --}}
                <div>
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" id="toggle-descuento"
                               class="w-4 h-4 text-blue-600 border-main rounded focus:ring-blue-500 dark:bg-slate-800">
                        <span class="text-sm text-secondary">Aplicar descuento por porcentaje</span>
                    </label>
                </div>

                {{-- Campo porcentaje (oculto por defecto) --}}
                <div id="campo-porcentaje" class="hidden">
                    <label for="porcentaje" class="label-main mb-1">
                        Porcentaje de descuento (%)
                    </label>
                    <input
                        type="number"
                        id="porcentaje"
                        min="0"
                        max="100"
                        step="0.01"
                        placeholder="0.00"
                        class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main"
                    >
                    <p id="error-porcentaje" class="hidden mt-1 text-xs text-red-600">El porcentaje no puede superar 100.</p>
                </div>

                {{-- Descuento manual --}}
                <div>
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" id="toggle-descuento-manual"
                               class="w-4 h-4 text-blue-600 border-main rounded focus:ring-blue-500 dark:bg-slate-800">
                        <span class="text-sm text-secondary">Aplicar descuento manual</span>
                    </label>
                </div>

                {{-- Total (editable) --}}
                <div>
                    <label for="total" class="label-main mb-1">
                        Total <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-secondary">S/</span>
                        <input
                            type="number"
                            id="total"
                            name="total"
                            step="0.01"
                            max="99999999.99"
                            readonly
                            value="{{ old('total', number_format($lavado->total, 2, '.', '')) }}"
                            class="w-full pl-8 pr-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main bg-slate-50 dark:bg-slate-800/50
                                   {{ $errors->has('total') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                        >
                    </div>
                    @error('total')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                                @include('pagos._form', ['metodosPago' => $metodosPago, 'metodoActual' => old('metodo_pago', $resumenPagos['mixto'] ? 'mixto' : ($resumenPagos['codigo'] ?? 'efectivo')), 'montos' => $resumenPagos['montos']])
            </div>

            {{-- ── Submit ── --}}
            <div class="flex items-center gap-3 mt-6">
                <button
                    type="submit"
                    aria-label="Guardar cambios"
                    data-requiere-caja
                    class="inline-flex items-center gap-2 px-5 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    Guardar cambios
                </button>
                <a href="{{ route('lavados.index') }}"
                   class="px-5 py-2 text-sm font-medium text-gray-600 dark:text-text-secondary-dark hover:text-gray-900 dark:hover:text-text-primary-dark transition-colors">
                    Cancelar
                </a>
            </div>

        </form>
    </div>

</div>

<script>
    window.serviciosExistentes = @json($serviciosExistentes);
    window.lavadoMetodoPago   = @json(old('metodo_pago', $resumenPagos['mixto'] ? 'mixto' : ($resumenPagos['codigo'] ?? 'efectivo')));
    window.lavadoMontos       = @json($resumenPagos['montos']);
</script>
@vite('resources/js/lavados/edit.js')
@endsection
