@php
    $identidad = $sitio->ajuste('identidad');
    $contacto = $sitio->ajuste('contacto');

    $reemplazos = [
        '{{negocio}}' => $identidad['nombre'] ?? '',
        '{{razon_social}}' => $identidad['razon_social'] ?? '',
        '{{ruc}}' => $identidad['ruc'] ?? '',
        '{{email}}' => $contacto['email'] ?? '',
        '{{telefono}}' => $contacto['telefono'] ?? '',
        '{{direccion}}' => $contacto['direccion'] ?? '',
        '{{horario}}' => $sitio->horarioTexto(),
        '{{ultima_actualizacion}}' => $pagina['actualizado_en']
            ? \Illuminate\Support\Carbon::parse($pagina['actualizado_en'])->format('d/m/Y')
            : '',
    ];

    $contenido = str_replace(array_keys($reemplazos), array_values($reemplazos), (string) $pagina['contenido']);
@endphp

<section class="bg-white-cold py-14 sm:py-20">
    <div class="mx-auto max-w-3xl px-4 sm:px-6">
        <article class="space-y-9 text-[15px] leading-relaxed text-steel-700 [&_a]:text-brand-blue-700 [&_a]:underline [&_h2]:text-xl [&_h2]:font-semibold [&_h2]:text-navy-900 [&_h3]:font-semibold [&_h3]:text-navy-900 [&_li]:ml-5 [&_li]:list-disc [&_ol_li]:list-decimal [&_p]:leading-relaxed">
            {!! $contenido !!}
        </article>

        @if (filled($pagina['actualizado_en'] ?? null))
            <p class="mt-10 border-t border-steel-200 pt-5 text-sm text-steel-500">
                Última actualización: {{ \Illuminate\Support\Carbon::parse($pagina['actualizado_en'])->format('d/m/Y') }}
            </p>
        @endif
    </div>
</section>
