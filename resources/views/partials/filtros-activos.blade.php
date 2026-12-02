{{--
    Chips de filtros activos.

    Uso:
        @include('partials.filtros-activos', ['excepto' => ['page']])

    `excepto` permite ocultar parámetros que no son filtros (por ejemplo,
    `page` o un identificador de vista). Cada chip enlaza a la URL actual sin
    ese parámetro; “Limpiar todo” vuelve a la ruta sin query string.
--}}
@php
    $excepto = $excepto ?? [];
    $etiquetas = [
        'q' => 'Búsqueda',
        'estado' => 'Estado',
        'tipo' => 'Tipo',
        'fuente' => 'Fuente',
        'categoria_id' => 'Categoría',
        'marca_id' => 'Marca',
        'proveedor_id' => 'Proveedor',
        'producto_id' => 'Producto',
        'tipo_vehiculo_id' => 'Tipo de vehículo',
        'trabajador_id' => 'Trabajador',
        'servicio_id' => 'Servicio',
        'usuario_id' => 'Usuario',
        'caja_id' => 'Caja',
        'metodo_pago' => 'Método de pago',
        'desde' => 'Desde',
        'hasta' => 'Hasta',
        'total_min' => 'Total mínimo',
        'total_max' => 'Total máximo',
        'precio_min' => 'Precio mínimo',
        'precio_max' => 'Precio máximo',
        'pago_min' => 'Pago mínimo',
        'pago_max' => 'Pago máximo',
        'monto_min' => 'Monto mínimo',
        'monto_max' => 'Monto máximo',
        'stock' => 'Stock',
        'precio_incoherente' => 'Coherencia de precios',
        'con' => 'Condición',
        'foto' => 'Foto',
        'uso' => 'Uso',
        'diferencia' => 'Diferencia',
        'eta' => 'Entrega',
        'rol' => 'Rol',
        'activo' => 'Activo',
        'es_efectivo' => 'Efectivo',
        'por_unidad' => 'Por unidad',
        'visible_web' => 'Visible en web',
        'productos' => 'Productos',
        'email_verificado' => 'Email verificado',
        'bloqueado' => 'Bloqueado',
        'protegido' => 'Protegido',
        'asistencia' => 'Asistencia',
        'condicion' => 'Condición',
        'con_vehiculos' => 'Vehículos',
        'con_cuenta' => 'Cuenta web',
        'lavados' => 'Lavados',
        'con_historial' => 'Historial',
        'sin_vin' => 'Sin VIN',
        'orden' => 'Orden',
        'vista' => 'Vista',
    ];

    // Valores legibles para filtros que no se muestran tal cual en la URL.
    $valoresLegibles = [
        'precio_incoherente' => ['1' => 'Incoherente', 'coherente' => 'Coherente'],
    ];

    $activos = collect(request()->query())
        ->except(array_merge(['page'], $excepto))
        ->filter(fn ($valor) => $valor !== null && $valor !== '');
@endphp

@if($activos->isNotEmpty())
    <div class="flex flex-wrap items-center gap-2 mb-3" aria-label="Filtros activos">
        @foreach($activos as $clave => $valor)
            @php
                $etiqueta = $etiquetas[$clave] ?? $clave;
                $textoValor = is_array($valor)
                    ? collect($valor)->flatten()->implode(', ')
                    : (string) $valor;

                if (isset($valoresLegibles[$clave][$textoValor])) {
                    $textoValor = $valoresLegibles[$clave][$textoValor];
                }
            @endphp

            <a href="{{ request()->fullUrlWithoutQuery([$clave]) }}"
               class="inline-flex items-center gap-1 rounded-full border border-main bg-surface px-3 py-1 text-xs text-secondary transition-colors hover:bg-gray-50 dark:hover:bg-slate-800"
               aria-label="Quitar filtro {{ $etiqueta }}">
                <span>{{ $etiqueta }}: {{ $textoValor }}</span>
                <span aria-hidden="true">×</span>
            </a>
        @endforeach

        <a href="{{ url()->current() }}"
           class="text-xs font-medium text-blue-600 hover:underline dark:text-blue-400">
            Limpiar todo
        </a>
    </div>
@endif
