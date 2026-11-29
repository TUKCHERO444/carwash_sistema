@extends('layouts.publica')

@section('titulo', 'Libro de Reclamaciones — Carwash El Chinito')

@section('descripcion', 'Registra un reclamo o una queja en el Libro de Reclamaciones de Carwash El Chinito. Conoce los datos necesarios, los canales y el plazo de respuesta.')

@section('content')

    @php
        $numeroReclamo = $sitio->whatsapp();

        $mensajeReclamo = 'Hola, quiero registrar un reclamo o queja en el Libro de Reclamaciones. '
            .'Nombre: ... | DNI/CE: ... | Correo: ... | Teléfono: ... | '
            .'Tipo: reclamo/queja | Producto o servicio: ... | Detalle: ... | Pedido: ...';

        $waReclamo = $numeroReclamo !== ''
            ? 'https://wa.me/'.$numeroReclamo.'?text='.rawurlencode($mensajeReclamo)
            : '';

        $asuntoCorreo = 'Libro de reclamaciones — '.$empresa['nombre'];
        $cuerpoCorreo = "Datos para el Libro de Reclamaciones:\n\n"
            ."Nombre completo: \n"
            ."DNI / CE: \n"
            ."Domicilio: \n"
            ."Correo: \n"
            ."Teléfono: \n"
            ."Tipo: reclamo o queja\n"
            ."Producto o servicio: \n"
            ."Monto (si aplica): \n"
            ."Detalle de los hechos: \n"
            ."Pedido concreto: \n";

        $mailReclamo = 'mailto:'.$empresa['email'].'?subject='.rawurlencode($asuntoCorreo).'&body='.rawurlencode($cuerpoCorreo);
    @endphp

    @include('publica.legal.partials.cabecera', [
        'titulo' => $pagina['titulo'] ?? 'Libro de Reclamaciones',
        'intro' => 'Un canal claro para dejar constancia de un reclamo sobre un producto o servicio, o de una queja sobre la atención.',
    ])

    @if (filled($pagina['contenido'] ?? null))
        @include('publica.legal.partials.contenido-editado', ['pagina' => $pagina])
    @else

    <section class="bg-white-cold py-14 sm:py-20">
        <div class="mx-auto max-w-3xl px-4 sm:px-6">
            <article class="space-y-9 text-[15px] leading-relaxed text-steel-700">

                <section class="space-y-3">
                    <h2 class="text-xl font-semibold text-navy-900">1. Qué es el Libro de Reclamaciones</h2>
                    <p>
                        Es el registro donde puedes dejar constancia de una disconformidad con un producto o
                        servicio, o de un malestar con la atención recibida. Se rige por el Código de Protección y
                        Defensa del Consumidor (Ley N.° 29571) y su normativa sobre Libro de Reclamaciones.
                    </p>
                    <p>
                        Registrar un reclamo no impide que sigas usando nuestros canales de atención ni limita tu
                        derecho a acudir a otras instancias.
                    </p>
                </section>

                <section class="space-y-3">
                    <h2 class="text-xl font-semibold text-navy-900">2. Reclamo o queja: cuál corresponde</h2>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="rounded-2xl border border-steel-200 bg-white p-5">
                            <h3 class="font-semibold text-navy-900">Reclamo</h3>
                            <p class="mt-1 text-sm">
                                Disconformidad relacionada con el producto o el servicio: precio, calidad, stock,
                                estado del vehículo, tiempo de entrega o condiciones ofrecidas.
                            </p>
                        </div>
                        <div class="rounded-2xl border border-steel-200 bg-white p-5">
                            <h3 class="font-semibold text-navy-900">Queja</h3>
                            <p class="mt-1 text-sm">
                                Malestar con la atención recibida: trato del personal, demoras en la respuesta o
                                problemas para comunicarte con el local.
                            </p>
                        </div>
                    </div>
                </section>

                <section class="space-y-3">
                    <h2 class="text-xl font-semibold text-navy-900">3. Datos que necesitamos</h2>
                    <ul class="list-disc space-y-2 pl-5">
                        <li>Nombre completo y apellidos.</li>
                        <li>DNI, carné de extranjería o pasaporte.</li>
                        <li>Domicilio.</li>
                        <li>Correo electrónico y teléfono de contacto.</li>
                        <li>Si quien reclama es menor de edad: datos de la madre, padre o representante.</li>
                        <li>Tipo de registro: reclamo o queja.</li>
                        <li>Producto o servicio involucrado y monto, si corresponde.</li>
                        <li>Descripción de los hechos y el pedido concreto.</li>
                        <li>Fecha y hora del incidente, si la recuerdas.</li>
                    </ul>
                </section>

                <section class="space-y-4">
                    <h2 class="text-xl font-semibold text-navy-900">4. Cómo registrar tu reclamo</h2>
                    <p>
                        Puedes enviarnos los datos por cualquiera de estos canales. Te confirmaremos la recepción por
                        el mismo medio y, si necesitas una constancia formal, indícalo en tu mensaje.
                    </p>

                    <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                        <a href="{{ $mailReclamo }}"
                           class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-cyan-500 px-6 py-3 text-sm font-semibold uppercase tracking-wide text-navy-900 transition-colors hover:bg-brand-cyan-400">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                            Enviar por correo
                        </a>

                        @if ($waReclamo)
                            <a href="{{ $waReclamo }}" target="_blank" rel="noopener"
                               class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#25D366] px-6 py-3 text-sm font-semibold uppercase tracking-wide text-[#072C17] transition-colors hover:bg-[#1FBD5A]">
                                <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51l-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                                </svg>
                                Enviar por WhatsApp
                            </a>
                        @endif

                        <a href="tel:{{ preg_replace('/\s+/', '', $empresa['telefono']) }}"
                           class="inline-flex items-center justify-center gap-2 rounded-xl border border-navy-200 px-6 py-3 text-sm font-semibold uppercase tracking-wide text-navy-900 transition-colors hover:border-brand-cyan-500 hover:text-brand-blue-700">
                            Llamar {{ $empresa['telefono'] }}
                        </a>
                    </div>

                    <p class="text-sm">
                        También puedes presentarlo en el local, en {{ $empresa['direccion'] }}, dentro del horario
                        {{ $empresa['horario'] }}.
                    </p>
                    <p class="text-sm">
                        El correo y el WhatsApp son canales de contacto operados por terceros; al usarlos, la
                        conversación se rige también por sus propias políticas.
                    </p>
                </section>

                <section class="space-y-3">
                    <h2 class="text-xl font-semibold text-navy-900">5. Plazo y respuesta</h2>
                    <p>
                        Te confirmaremos la recepción y responderemos el reclamo o la queja en un plazo máximo de
                        <strong class="text-navy-900">15 días hábiles</strong>, contados desde su registro, salvo que
                        la normativa exija un plazo distinto.
                    </p>
                    <p>
                        Si necesitamos información adicional, te la pediremos por el mismo canal. Si no estás
                        conforme con la respuesta, puedes acudir a INDECOPI o a la instancia de consumo que
                        corresponda.
                    </p>
                </section>

                <section class="space-y-3">
                    <h2 class="text-xl font-semibold text-navy-900">6. Qué hacemos con tus datos</h2>
                    <p>
                        Los datos del reclamo se usan únicamente para identificarte, investigar el caso, responderte y
                        mantener la constancia exigida por ley. No se usan para publicidad ni se comparten con
                        terceros, salvo que sea necesario para atender el caso o por obligación legal.
                    </p>
                    <p>
                        Se conservan durante el plazo legal y el tiempo necesario para acreditar la atención. Puedes
                        ejercer tus derechos de acceso, rectificación, cancelación u oposición escribiendo a
                        <a href="mailto:{{ $empresa['email'] }}" class="font-semibold text-brand-blue-700 hover:text-brand-cyan-600">{{ $empresa['email'] }}</a>.
                        El detalle está en la
                        <a href="{{ route('publica.privacidad') }}" class="font-semibold text-brand-blue-700 hover:text-brand-cyan-600">política de privacidad y cookies</a>.
                    </p>
                </section>

            </article>

            @include('publica.legal.partials.contacto', ['empresa' => $empresa])
        </div>
    </section>

    @endif

    @include('publica.partials.sellos-confianza')

@endsection
