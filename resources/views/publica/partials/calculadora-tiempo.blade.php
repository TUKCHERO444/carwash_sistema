{{--
    Calculadora pública de tiempo de atención (IA operativa).

    Es anónima a propósito: solo envía tipo de vehículo y servicios (ids de
    catálogo). No pide ni devuelve datos personales. La lógica vive en
    resources/js/ia/tiempo-estimado.js y el endpoint GET /tiempo-estimado.
--}}
@php($maxServicios = (int) config('ia.publico.max_servicios', 6))

<section id="calcula-tu-tiempo" class="bg-navy-900 py-16 sm:py-20">
    <div class="mx-auto max-w-4xl px-4 sm:px-6">
        <div class="mx-auto max-w-2xl text-center" data-cw-group>
            <span class="text-sm font-semibold uppercase tracking-widest text-brand-cyan-400" data-cw-anim="up">
                Planifica tu visita
            </span>
            <h2 class="mt-3 text-3xl sm:text-4xl font-semibold uppercase tracking-tight text-white-cold" data-cw-anim="up">
                ¿Cuánto tardará tu lavado?
            </h2>
            <p class="mt-4 text-base leading-relaxed text-navy-100" data-cw-anim="up">
                Elige tu vehículo y los servicios. Te damos una estimación con el margen real
                de nuestras últimas atenciones.
            </p>
        </div>

        @if ($serviciosWeb->isEmpty())
            <div class="mt-10 rounded-2xl border border-dashed border-steel-600 bg-navy-800 p-8 text-center text-navy-100">
                Estamos actualizando nuestro catálogo de servicios. Escríbenos por WhatsApp y te ayudamos.
            </div>
        @else
            <form id="ia-calculadora" class="mt-10 rounded-2xl bg-white p-6 shadow-xl sm:p-8" novalidate>
                <div class="grid gap-6 sm:grid-cols-2">
                    <div>
                        <label for="ia-tipo-vehiculo" class="block text-sm font-semibold text-navy-900">
                            Tipo de vehículo
                        </label>
                        <select id="ia-tipo-vehiculo" name="tipo_vehiculo"
                                class="mt-2 w-full rounded-lg border border-steel-200 bg-white px-3 py-2.5 text-sm text-navy-900 focus:border-brand-blue-600 focus:outline-none focus:ring-2 focus:ring-brand-cyan-400">
                            <option value="">No especificar</option>
                            @foreach ($tiposVehiculo as $tipo)
                                <option value="{{ $tipo->id }}">{{ $tipo->nombre }}</option>
                            @endforeach
                        </select>
                    </div>

                    <fieldset>
                        <legend class="block text-sm font-semibold text-navy-900">
                            Servicios
                            <span class="font-normal text-steel-500">(hasta {{ $maxServicios }})</span>
                        </legend>

                        <div class="mt-2 max-h-44 space-y-2 overflow-y-auto rounded-lg border border-steel-200 p-3">
                            @foreach ($serviciosWeb as $servicio)
                                <label class="flex cursor-pointer items-center gap-2 text-sm text-steel-700">
                                    <input type="checkbox" name="servicios" value="{{ $servicio->id }}"
                                           class="h-4 w-4 rounded border-steel-200 text-brand-blue-600 focus:ring-brand-cyan-400">
                                    <span>{{ $servicio->nombre }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                </div>

                <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-steel-500">
                        Estimación referencial. No reserva tu turno ni comparte tus datos.
                    </p>

                    <button id="ia-calcular" type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-blue-700 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-blue-800 focus:outline-none focus:ring-2 focus:ring-brand-cyan-400 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Calcular tiempo
                    </button>
                </div>

                <p id="ia-error" class="mt-4 hidden rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700" role="alert"></p>

                <div id="ia-resultado" class="mt-6 hidden rounded-xl border border-brand-blue-100 bg-brand-blue-50 p-5 text-center"
                     role="status" aria-live="polite" aria-busy="false">
                    <p id="ia-minutos" class="text-4xl font-semibold text-navy-900"></p>
                    <p id="ia-rango" class="mt-1 text-sm font-medium text-brand-blue-800"></p>
                    <p id="ia-nota" class="mt-2 text-xs text-steel-600"></p>
                </div>
            </form>
        @endif
    </div>
</section>
