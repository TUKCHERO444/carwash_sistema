@extends('layouts.publica')

@section('titulo', 'Términos y condiciones — Carwash El Chinito')

@section('descripcion', 'Conoce cómo funciona el sitio de Carwash El Chinito, cómo se confirman precios y stock, y qué datos se capturan al usar el catálogo, el carrito y los canales de contacto.')

@section('content')

    @include('publica.legal.partials.cabecera', [
        'titulo' => $pagina['titulo'] ?? 'Términos y condiciones',
        'intro' => 'Estas condiciones explican qué puedes hacer en este sitio, cómo se confirman los precios y el stock, y qué ocurre con los datos que compartes al usarlo.',
    ])

    @if (filled($pagina['contenido'] ?? null))
        @include('publica.legal.partials.contenido-editado', ['pagina' => $pagina])
    @else

    <section class="bg-white-cold py-14 sm:py-20">
        <div class="mx-auto max-w-3xl px-4 sm:px-6">
            <article class="space-y-9 text-[15px] leading-relaxed text-steel-700">

                <section class="space-y-3">
                    <h2 class="text-xl font-semibold text-navy-900">1. Quiénes somos y qué ofrece el sitio</h2>
                    <p>
                        Este sitio pertenece a <strong class="text-navy-900">{{ $empresa['nombre'] }}</strong>, con domicilio en
                        {{ $empresa['direccion'] }}. Su finalidad es mostrar el catálogo de productos y servicios de
                        estética automotriz, permitir consultas y cotizaciones, y facilitar el contacto con el local.
                    </p>
                    <p>
                        El sitio <strong class="text-navy-900">no procesa pagos en línea</strong> ni solicita números de
                        tarjeta, claves bancarias ni códigos de pago. Las compras y los servicios se coordinan por
                        WhatsApp o directamente en el local.
                    </p>
                    <p>
                        El uso del sitio implica aceptar estas condiciones. Si no estás de acuerdo, puedes limitarte a
                        consultar la información pública o contactarnos para resolver tus dudas.
                    </p>
                </section>

                <section class="space-y-3">
                    <h2 class="text-xl font-semibold text-navy-900">2. Uso del sitio</h2>
                    <ul class="list-disc space-y-2 pl-5">
                        <li>Usa el sitio de forma lícita y respetuosa; no intentes acceder a cuentas ajenas, alterar el contenido ni afectar su funcionamiento.</li>
                        <li>No está permitido extraer, copiar o reutilizar masivamente el catálogo, las fotos o los textos sin autorización.</li>
                        <li>La información del catálogo es referencial. Las fotos pueden variar ligeramente respecto al producto o al acabado final.</li>
                        <li>Podemos actualizar, corregir o retirar contenido y funcionalidades sin previo aviso.</li>
                    </ul>
                </section>

                <section class="space-y-3">
                    <h2 class="text-xl font-semibold text-navy-900">3. Productos, precios y stock</h2>
                    <p>
                        Los precios se muestran en soles peruanos (S/) y pueden cambiar sin previo aviso. La
                        disponibilidad de productos y la programación de servicios están sujetas a confirmación.
                    </p>
                    <p>
                        La publicación de un producto o de un precio no constituye una reserva ni una venta
                        confirmada. La operación se perfecciona cuando el local confirma el stock, el precio final y
                        la forma de entrega o atención.
                    </p>
                </section>

                <section class="space-y-3">
                    <h2 class="text-xl font-semibold text-navy-900">4. Carrito y cotizaciones</h2>
                    <p>
                        El carrito sirve para preparar una <strong class="text-navy-900">cotización referencial</strong>.
                        No reserva stock, no genera una venta y no bloquea precios. Al enviarlo, se genera un PDF con
                        tu nombre, los productos, cantidades, precios y total, y se comparte un enlace por WhatsApp
                        para que el local confirme la operación.
                    </p>
                    <p>
                        El formulario de <a href="{{ route('publica.cotiza') }}" class="font-semibold text-brand-blue-700 hover:text-brand-cyan-600">cotización</a>
                        abre WhatsApp con el mensaje que tú escribes. No reemplaza una evaluación técnica: el tiempo,
                        el precio y la disponibilidad final de un servicio se confirman con el equipo.
                    </p>
                </section>

                <section class="space-y-3">
                    <h2 class="text-xl font-semibold text-navy-900">5. Cuenta de cliente</h2>
                    <ul class="list-disc space-y-2 pl-5">
                        <li>Para crear una cuenta se solicita nombre, correo electrónico y contraseña; el DNI y el teléfono son opcionales.</li>
                        <li>También puedes ingresar con Google. En ese caso recibimos tu correo, tu nombre y el identificador de tu cuenta de Google para vincularte de forma segura.</li>
                        <li>Eres responsable de mantener la confidencialidad de tu contraseña y de las acciones realizadas desde tu cuenta.</li>
                        <li>Podemos suspender cuentas que incumplan estas condiciones o que se usen de forma fraudulenta.</li>
                    </ul>
                </section>

                <section class="space-y-3">
                    <h2 class="text-xl font-semibold text-navy-900">6. Datos personales</h2>
                    <p>
                        Capturamos solo los datos necesarios para atenderte: los de tu cuenta, los del carrito, los
                        del formulario de cotización (que no se almacena en la web), los del asistente virtual y los
                        de tu reclamo si nos escribes. El detalle completo, los terceros que intervienen y las cookies
                        que usamos están en nuestra
                        <a href="{{ route('publica.privacidad') }}" class="font-semibold text-brand-blue-700 hover:text-brand-cyan-600">política de privacidad y cookies</a>.
                    </p>
                    <p>
                        No vendemos tus datos. Puedes solicitar acceso, corrección o eliminación escribiendo a
                        <a href="mailto:{{ $empresa['email'] }}" class="font-semibold text-brand-blue-700 hover:text-brand-cyan-600">{{ $empresa['email'] }}</a>.
                    </p>
                </section>

                <section class="space-y-3">
                    <h2 class="text-xl font-semibold text-navy-900">7. Comunicaciones por WhatsApp y correo</h2>
                    <p>
                        Cuando pulsas un enlace de WhatsApp, sales de este sitio y la conversación se rige por las
                        condiciones y la política de privacidad de WhatsApp (Meta). Lo mismo ocurre con los correos
                        que envíes a la dirección de contacto.
                    </p>
                    <p>
                        Usamos el correo para verificaciones de cuenta, recuperación de acceso y respuestas a tus
                        consultas. No enviamos publicidad sin una base que la autorice.
                    </p>
                </section>

                <section class="space-y-3">
                    <h2 class="text-xl font-semibold text-navy-900">8. Propiedad intelectual</h2>
                    <p>
                        Los textos, el diseño, las fotos propias y los elementos gráficos del sitio pertenecen a
                        {{ $empresa['nombre'] }} o se usan con autorización. Las marcas de productos y los logotipos
                        de terceros se muestran únicamente con fines informativos y pertenecen a sus titulares.
                    </p>
                </section>

                <section class="space-y-3">
                    <h2 class="text-xl font-semibold text-navy-900">9. Enlaces y servicios de terceros</h2>
                    <p>
                        El sitio se apoya en servicios externos para funciones concretas: Cloudinary (imágenes),
                        Google (inicio de sesión, tipografía y asistente virtual), WhatsApp (contacto y envío del
                        carrito), Pexels (video de fondo) y YouTube (video de la portada, que solo se carga si pulsas
                        reproducir). No controlamos sus políticas ni la disponibilidad de sus servicios.
                    </p>
                </section>

                <section class="space-y-3">
                    <h2 class="text-xl font-semibold text-navy-900">10. Disponibilidad y responsabilidad</h2>
                    <p>
                        Procuramos que el sitio esté disponible y actualizado, pero puede interrumpirse por
                        mantenimiento, fallos de red o causas ajenas. La información se ofrece “tal como está” y no
                        garantiza resultados específicos de un servicio hasta que el equipo evalúe el vehículo.
                    </p>
                    <p>
                        Nada en estas condiciones limita los derechos que la legislación peruana reconoce a los
                        consumidores.
                    </p>
                </section>

                <section class="space-y-3">
                    <h2 class="text-xl font-semibold text-navy-900">11. Reclamos</h2>
                    <p>
                        Si algo no salió como esperabas, puedes registrar un reclamo o una queja en nuestro
                        <a href="{{ route('publica.reclamaciones') }}" class="font-semibold text-brand-blue-700 hover:text-brand-cyan-600">Libro de Reclamaciones</a>.
                        Ahí explicamos los datos necesarios, los canales disponibles y el plazo de respuesta.
                    </p>
                </section>

                <section class="space-y-3">
                    <h2 class="text-xl font-semibold text-navy-900">12. Cambios y ley aplicable</h2>
                    <p>
                        Podemos actualizar estas condiciones para reflejar cambios en el sitio o en la normativa.
                        La versión vigente es la publicada en esta página, con su fecha de actualización. Se rigen por
                        la legislación de la República del Perú.
                    </p>
                </section>

            </article>

            @include('publica.legal.partials.contacto', ['empresa' => $empresa])
        </div>
    </section>

    @endif

    @include('publica.partials.sellos-confianza')

@endsection
