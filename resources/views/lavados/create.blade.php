@extends('layouts.app')

@section('content')
<div class="p-4 sm:p-6">

    {{-- Flash messages --}}
    @if(session('success'))
        <div role="alert" class="mb-4 px-4 py-3 rounded-lg bg-green-100 text-green-800 border border-green-200 text-sm dark:bg-green-900/20 dark:text-green-400 dark:border-green-700/50">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div role="alert" class="mb-4 px-4 py-3 rounded-lg bg-red-100 text-red-800 border border-red-200 text-sm dark:bg-red-900/20 dark:text-red-400 dark:border-red-700/50">
            {{ session('error') }}
        </div>
    @endif

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-6">
        <h1 class="text-2xl font-semibold text-gray-800 dark:text-text-primary-dark">Nuevo Lavado</h1>
        <a href="{{ route('lavados.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Volver
        </a>
    </div>

    {{-- Form container --}}
    <div class="bg-surface rounded-lg border border-main p-6">
        <form id="form-lavado" action="{{ route('lavados.store') }}" method="POST" enctype="multipart/form-data" novalidate>
            @csrf

            {{-- Validation error for servicios --}}
            @error('servicios')
                <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-400 text-sm text-red-600">
                    {{ $message }}
                </div>
            @enderror

            {{-- Errores de validación sin campo propio (p. ej. servicios.1.servicio_id) --}}
            @include('partials.errores-validacion', ['excluir' => ['servicios', 'tipo_vehiculo_id', 'nivel_suciedad', 'placa', 'nombre', 'dni', 'telefono', 'fecha', 'foto', 'trabajadores_ids']])

            {{-- ── Placa (verificación obligatoria) ── --}}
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
                    value="{{ old('placa') }}"
                    placeholder="Ej: ABC-123"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('placa') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                >
                @error('placa')
                    <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            {{-- Opciones de búsqueda de placa --}}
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
                            class="hidden items-center gap-1 px-3 py-1.5 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-xs font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                        Continuar registro
                    </button>
                </div>
                <p class="mt-1 text-xs text-secondary">
                    Verifique la placa para habilitar el resto del formulario. Si el vehículo no existe,
                    complete los datos del cliente para darlo de alta.
                </p>
            </div>

            {{-- Aviso de bloqueo hasta verificar la placa ── --}}
            <div id="aviso-verificacion" class="mb-5 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-700/50 dark:bg-amber-900/20 dark:text-amber-300">
                <p id="aviso-verificacion-bloqueo">
                    Escriba la placa y pulse <strong>«Buscar cliente»</strong> para verificar el vehículo.
                    Los demás campos se habilitarán al completar la verificación.
                </p>
                <p id="aviso-verificacion-fantasma" class="hidden mt-1">
                    El cliente registrado no tiene nombre ni DNI. Complete los datos para actualizarlo.
                </p>
            </div>

            {{-- Los campos del ticket quedan bloqueados hasta verificar la placa ── --}}
            <fieldset id="campos-ticket" disabled class="transition-opacity disabled:opacity-60">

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
                            {{ old('tipo_vehiculo_id') == $tipoVehiculo->id ? 'selected' : '' }}
                        >
                            {{ $tipoVehiculo->nombre }} — S/ {{ number_format($tipoVehiculo->precio, 2) }}
                        </option>
                    @endforeach
                </select>
                @error('tipo_vehiculo_id')
                    <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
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
                        <option value="{{ $valor }}" {{ old('nivel_suciedad', 'normal') === $valor ? 'selected' : '' }}>
                            {{ $etiqueta }}
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-secondary">
                    Se usa para estimar el tiempo de atención. Un auto muy sucio tarda más.
                </p>
                @error('nivel_suciedad')
                    <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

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
                    value="{{ old('nombre') }}"
                    placeholder="Nombre del cliente"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('nombre') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                >
                @error('nombre')
                    <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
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
                        value="{{ old($campo) }}"
                        placeholder="{{ $etiqueta }} del cliente"
                        class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                               {{ $errors->has($campo) ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                    >
                    @error($campo)
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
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
                    value="{{ old('dni') }}"
                    placeholder="DNI del cliente"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('dni') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                >
                @error('dni')
                    <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
                <button type="button" id="btn-consultar-dni"
                        class="mt-2 inline-flex items-center gap-1 rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-medium text-white transition-colors hover:bg-blue-700">
                    <span id="label-consultar-dni">Buscar cliente por DNI</span>
                </button>
                <p id="dni-estado" class="mt-1 hidden text-xs text-secondary"></p>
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
                    value="{{ old('telefono') }}"
                    placeholder="Teléfono del cliente"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('telefono') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                >
                @error('telefono')
                    <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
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
                    value="{{ old('fecha', date('Y-m-d')) }}"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main bg-slate-50 dark:bg-slate-800/50 cursor-not-allowed
                           {{ $errors->has('fecha') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                >
                @error('fecha')
                    <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            {{-- ── Foto ── --}}
            <div class="mb-5">
                <label for="foto" class="label-main mb-1">
                    Foto del vehículo <span class="text-secondary font-normal">(opcional)</span>
                </label>
                <input
                    type="file"
                    id="foto"
                    name="foto"
                    accept="image/*"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('foto') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                >
                @error('foto')
                    <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
                <img id="foto-preview" src="" alt="Vista previa" class="hidden mt-3 rounded-lg max-h-48 object-cover border border-main">
            </div>

            {{-- ── Trabajadores ── --}}
            <x-selector-trabajadores
                :trabajadores="$trabajadores"
                :sin-asistencia="$trabajadoresSinAsistencia"
                :seleccionados="old('trabajadores_ids', [])"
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
                <table id="tabla-servicios" 
                       data-validate-table 
                       data-validate-min-rows="1" 
                       data-validate-error-id="error-servicios"
                       class="min-w-full divide-y divide-main">
                    <thead class="bg-gray-50 dark:bg-slate-800/50">
                        <tr>
                            <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-secondary uppercase tracking-wider">Servicio</th>
                            <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-secondary uppercase tracking-wider">Precio</th>
                            <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-secondary uppercase tracking-wider">Cantidad</th>
                            <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-secondary uppercase tracking-wider">Eliminar</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-servicios" class="bg-surface divide-y divide-main">
                        {{-- Rows rendered by JS --}}
                    </tbody>
                </table>
                <p id="error-servicios" class="hidden mt-2 text-xs text-red-600 dark:text-red-400"></p>
            </div>

            {{-- ── Precio estimado (solo indicador visual) ── --}}
            <div class="mb-6 max-w-sm">
                <label class="label-main mb-1">Precio estimado</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-secondary">S/</span>
                    <input
                        type="text"
                        id="precio-display"
                        readonly
                        value="0.00"
                        class="w-full pl-8 pr-3 py-2 border rounded-lg text-sm focus:outline-none input-main bg-slate-50 dark:bg-slate-800/50"
                    >
                </div>
                <p class="mt-1 text-xs text-secondary">Referencial. El precio final se calculará al guardar.</p>
            </div>

            {{-- ── Submit ── --}}
            <div class="flex items-center gap-3 mt-6">
                <button
                    type="submit"
                    aria-label="Registrar lavado"
                    data-requiere-caja
                    class="inline-flex items-center gap-2 px-5 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    Registrar lavado
                </button>
                <a href="{{ route('lavados.index') }}"
                   class="px-5 py-2 text-sm font-medium text-gray-600 dark:text-text-secondary-dark hover:text-gray-900 dark:hover:text-text-primary-dark transition-colors">
                    Cancelar
                </a>
            </div>

            </fieldset>

        </form>
    </div>

</div>

<script>
    window.oldServicios = @json(old('servicios', []));
    window.catalogoServicios = @json($catalogoServicios ?? []);
</script>
@vite('resources/js/lavados/create.js')
@endsection
