@extends('layouts.publica')

@section('titulo', 'Privacidad y cookies — Carwash El Chinito')

@section('descripcion', 'Qué datos captura Carwash El Chinito en su web, para qué los usa, cuánto tiempo los conserva, qué cookies utiliza y cómo ejercer tus derechos.')

@section('content')

    @include('publica.legal.partials.cabecera', [
        'titulo' => $pagina['titulo'] ?? 'Privacidad y cookies',
        'intro' => 'Qué datos captura la web, para qué se usan, con quién se comparten y cómo puedes controlarlos. Sin letra pequeña.',
    ])

    @if (filled($pagina['contenido'] ?? null))
        @include('publica.legal.partials.contenido-editado', ['pagina' => $pagina])
    @else

    <section class="bg-white-cold py-14 sm:py-20">
        <div class="mx-auto max-w-3xl px-4 sm:px-6">
            <article class="space-y-9 text-[15px] leading-relaxed text-steel-700">

                <section class="space-y-3">
                    <h2 class="text-xl font-semibold text-navy-900">1. Responsable del tratamiento</h2>
                    <p>
                        <strong class="text-navy-900">{{ $empresa['nombre'] }}</strong>, con domicilio en
                        {{ $empresa['direccion'] }}, es responsable de los datos personales que se capturan a través
                        de este sitio. Para cualquier consulta puedes escribir a
                        <a href="mailto:{{ $empresa['email'] }}" class="font-semibold text-brand-blue-700 hover:text-brand-cyan-600">{{ $empresa['email'] }}</a>
                        o llamar al {{ $empresa['telefono'] }}.
                    </p>
                    <p>
                        Tratamos los datos conforme a la Ley N.° 29733, Ley de Protección de Datos Personales, y su
                        reglamento.
                    </p>
                </section>

                <section class="space-y-4">
                    <h2 class="text-xl font-semibold text-navy-900">2. Qué datos capturamos y para qué</h2>

                    <div class="space-y-2 rounded-2xl border border-steel-200 bg-white p-5">
                        <h3 class="font-semibold text-navy-900">Navegación técnica</h3>
                        <p>
                            Como cualquier sitio web, el servidor registra la dirección IP, el navegador, la fecha y
                            la página solicitada para mantener la seguridad, diagnosticar errores y prevenir abusos.
                            No se usan para perfilarte publicitariamente.
                        </p>
                    </div>

                    <div class="space-y-2 rounded-2xl border border-steel-200 bg-white p-5">
                        <h3 class="font-semibold text-navy-900">Buscador</h3>
                        <p>
                            El término que escribes se envía al servidor para encontrar productos y servicios. No se
                            guarda en la base de datos ni se asocia a tu cuenta.
                        </p>
                    </div>

                    <div class="space-y-2 rounded-2xl border border-steel-200 bg-white p-5">
                        <h3 class="font-semibold text-navy-900">Formulario de cotización</h3>
                        <p>
                            Solicita tu nombre, celular y mensaje. <strong class="text-navy-900">No se almacena en la
                            base de datos</strong>: el sitio arma el texto y abre WhatsApp para que tú decidas enviarlo.
                            Para evitar spam se guarda en caché un hash de tu IP durante 12 horas; no se guarda la IP
                            en claro ni el contenido del mensaje.
                        </p>
                    </div>

                    <div class="space-y-2 rounded-2xl border border-steel-200 bg-white p-5">
                        <h3 class="font-semibold text-navy-900">Cuenta de cliente</h3>
                        <p>
                            Si te registras, guardamos tu nombre, correo electrónico y contraseña cifrada. El DNI y el
                            teléfono son opcionales. Usamos el correo para verificar la cuenta y para la recuperación
                            de acceso.
                        </p>
                        <p>
                            Si ingresas con Google, recibimos tu correo, tu nombre y un identificador técnico de tu
                            cuenta de Google (no tu contraseña). También guardamos la fecha del vínculo y del último
                            ingreso.
                        </p>
                    </div>

                    <div class="space-y-2 rounded-2xl border border-steel-200 bg-white p-5">
                        <h3 class="font-semibold text-navy-900">Carrito y cotización en PDF</h3>
                        <p>
                            El carrito guarda los productos, cantidades, precios y total asociados a tu cuenta. Al
                            generar el PDF se incluyen tu nombre y correo, y el archivo queda en el almacenamiento
                            público del sitio con un enlace para compartirlo por WhatsApp. Se mantiene
                            <strong class="text-navy-900">un solo PDF vigente por usuario</strong>: al generar uno
                            nuevo, el anterior se elimina.
                        </p>
                    </div>

                    <div class="space-y-2 rounded-2xl border border-steel-200 bg-white p-5">
                        <h3 class="font-semibold text-navy-900">Asistente virtual</h3>
                        <p>
                            Cuando usas el chatbot, tu mensaje y los últimos turnos de la conversación se envían a
                            Google (Gemini) para generar la respuesta. El sitio no guarda el historial en su base de
                            datos; el navegador lo mantiene mientras dura la conversación.
                        </p>
                    </div>

                    <div class="space-y-2 rounded-2xl border border-steel-200 bg-white p-5">
                        <h3 class="font-semibold text-navy-900">Calculadora de tiempo</h3>
                        <p>
                            La estimación de tiempo solo usa el tipo de vehículo y los servicios seleccionados. No
                            requiere datos personales y se calcula en el servidor; no se asocia a tu identidad.
                        </p>
                    </div>

                    <div class="space-y-2 rounded-2xl border border-steel-200 bg-white p-5">
                        <h3 class="font-semibold text-navy-900">Reclamos y contacto</h3>
                        <p>
                            Si registras un reclamo o nos escribes por correo o WhatsApp, usamos los datos que nos
                            proporciones (nombre, documento, contacto, detalle del caso) solo para atenderte y dejar
                            constancia. El detalle está en el
                            <a href="{{ route('publica.reclamaciones') }}" class="font-semibold text-brand-blue-700 hover:text-brand-cyan-600">Libro de Reclamaciones</a>.
                        </p>
                    </div>
                </section>

                <section class="space-y-3">
                    <h2 class="text-xl font-semibold text-navy-900">3. Base legal</h2>
                    <ul class="list-disc space-y-2 pl-5">
                        <li><strong class="text-navy-900">Ejecución de la relación:</strong> crear y mantener tu cuenta, gestionar el carrito, atender cotizaciones y servicios.</li>
                        <li><strong class="text-navy-900">Consentimiento:</strong> enviar el formulario de cotización, usar el chatbot o registrar un reclamo.</li>
                        <li><strong class="text-navy-900">Interés legítimo y seguridad:</strong> prevenir fraudes, limitar spam, auditar accesos y mantener la disponibilidad del sitio.</li>
                        <li><strong class="text-navy-900">Obligaciones legales:</strong> conservar información cuando la normativa lo exija.</li>
                    </ul>
                </section>

                <section class="space-y-4">
                    <h2 class="text-xl font-semibold text-navy-900">4. Cookies y almacenamiento local</h2>
                    <p>
                        Usamos únicamente cookies necesarias para que el sitio funcione. No usamos cookies de
                        publicidad ni de analítica de terceros.
                    </p>

                    <div class="overflow-x-auto rounded-2xl border border-steel-200 bg-white">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-steel-200 bg-white-cold text-xs uppercase tracking-widest text-steel-600">
                                <tr>
                                    <th class="px-4 py-3">Cookie</th>
                                    <th class="px-4 py-3">Finalidad</th>
                                    <th class="px-4 py-3">Duración</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-steel-200">
                                <tr>
                                    <td class="px-4 py-3 font-mono text-xs text-navy-900">{{ config('session.cookie') }}</td>
                                    <td class="px-4 py-3">Mantener tu sesión, el carrito y el formulario mientras navegas.</td>
                                    <td class="px-4 py-3">120 minutos</td>
                                </tr>
                                <tr>
                                    <td class="px-4 py-3 font-mono text-xs text-navy-900">XSRF-TOKEN</td>
                                    <td class="px-4 py-3">Proteger los formularios frente a envíos falsificados.</td>
                                    <td class="px-4 py-3">Sesión</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <p>
                        Al iniciar sesión con Google, Google puede usar sus propias cookies en su dominio. Si pulsas
                        “reproducir” en el video de YouTube, se carga un reproductor de
                        <span class="font-medium text-navy-900">youtube-nocookie.com</span> que puede registrar datos
                        técnicos según su política. Las imágenes se sirven desde Cloudinary y los videos de fondo
                        desde Pexels; estos proveedores reciben la solicitud y la IP del navegador.
                    </p>
                    <p>
                        Puedes bloquear o eliminar cookies desde la configuración de tu navegador. Si bloqueas las
                        cookies necesarias, no podrás iniciar sesión ni usar el carrito.
                    </p>
                </section>

                <section class="space-y-3">
                    <h2 class="text-xl font-semibold text-navy-900">5. Con quién se comparten</h2>
                    <ul class="list-disc space-y-2 pl-5">
                        <li><strong class="text-navy-900">Google:</strong> inicio de sesión con Google y procesamiento de mensajes del chatbot (Gemini). También se solicita la tipografía del sitio.</li>
                        <li><strong class="text-navy-900">WhatsApp (Meta):</strong> cuando pulsas un enlace de contacto o envías el carrito, la conversación ocurre en WhatsApp.</li>
                        <li><strong class="text-navy-900">Cloudinary:</strong> alojamiento y entrega de imágenes del catálogo.</li>
                        <li><strong class="text-navy-900">Pexels y YouTube:</strong> entrega del video de fondo y del video de la portada.</li>
                        <li><strong class="text-navy-900">Proveedor de hosting y correo:</strong> alojamiento del sitio y envío de correos de verificación o recuperación.</li>
                    </ul>
                    <p>
                        No vendemos, alquilamos ni cedemos tus datos a terceros con fines publicitarios. Solo los
                        compartimos cuando es necesario para el servicio, con tu consentimiento o por obligación legal.
                        Algunos proveedores pueden procesar datos fuera del Perú; lo hacen bajo sus propias garantías
                        contractuales.
                    </p>
                </section>

                <section class="space-y-3">
                    <h2 class="text-xl font-semibold text-navy-900">6. Cuánto tiempo conservamos los datos</h2>
                    <ul class="list-disc space-y-2 pl-5">
                        <li><strong class="text-navy-900">Sesión:</strong> 120 minutos desde la última actividad.</li>
                        <li><strong class="text-navy-900">Límite de cotizaciones:</strong> el hash de IP se conserva 12 horas.</li>
                        <li><strong class="text-navy-900">Carrito y PDF:</strong> mientras la cuenta esté activa; el PDF se reemplaza al generar uno nuevo.</li>
                        <li><strong class="text-navy-900">Cuenta:</strong> hasta que solicites su eliminación o durante el tiempo necesario para obligaciones legales.</li>
                        <li><strong class="text-navy-900">Reclamos:</strong> durante el plazo legal para atenderlos y acreditarlos.</li>
                        <li><strong class="text-navy-900">Registros de seguridad:</strong> el tiempo necesario para auditar accesos y prevenir fraudes.</li>
                    </ul>
                </section>

                <section class="space-y-3">
                    <h2 class="text-xl font-semibold text-navy-900">7. Tus derechos</h2>
                    <p>
                        Puedes solicitar acceso a tus datos, su rectificación, cancelación u oposición, así como
                        retirar tu consentimiento, escribiendo a
                        <a href="mailto:{{ $empresa['email'] }}" class="font-semibold text-brand-blue-700 hover:text-brand-cyan-600">{{ $empresa['email'] }}</a>.
                        Indica tu nombre y el correo o teléfono asociado para poder ubicar tu información.
                    </p>
                    <p>
                        Responderemos en los plazos que establece la normativa. Si consideras que no atendimos
                        correctamente tu solicitud, puedes acudir a la Autoridad Nacional de Protección de Datos
                        Personales (ANPD) del Ministerio de Justicia y Derechos Humanos.
                    </p>
                </section>

                <section class="space-y-3">
                    <h2 class="text-xl font-semibold text-navy-900">8. Seguridad</h2>
                    <p>
                        Aplicamos medidas técnicas y organizativas razonables: conexión cifrada cuando el sitio se
                        sirve por HTTPS, contraseñas almacenadas con hash, control de accesos, registros de auditoría
                        y límites contra abusos. Ningún sistema es infalible; si detectamos un incidente relevante,
                        actuaremos para contenerlo y comunicarlo cuando corresponda.
                    </p>
                </section>

                <section class="space-y-3">
                    <h2 class="text-xl font-semibold text-navy-900">9. Menores de edad</h2>
                    <p>
                        El sitio está orientado a personas adultas. No recopilamos conscientemente datos de menores.
                        Si detectamos una cuenta creada por un menor sin autorización, la eliminaremos a solicitud de
                        su representante.
                    </p>
                </section>

                <section class="space-y-3">
                    <h2 class="text-xl font-semibold text-navy-900">10. Cambios en esta política</h2>
                    <p>
                        Podemos actualizar esta política cuando cambien las funciones del sitio o la normativa. La
                        versión vigente es la publicada aquí, con su fecha de actualización.
                    </p>
                </section>

            </article>

            @include('publica.legal.partials.contacto', ['empresa' => $empresa])
        </div>
    </section>

    @endif

    @include('publica.partials.sellos-confianza')

@endsection
