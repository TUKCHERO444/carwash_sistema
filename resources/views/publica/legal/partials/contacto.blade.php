{{-- Bloque de contacto legal reutilizable. Recibe $empresa (config carwash). --}}
<div class="mt-10 rounded-2xl border border-steel-200 bg-white p-6 sm:p-8">
    <h2 class="text-lg font-semibold text-navy-900">Contacto</h2>
    <p class="mt-2 text-sm leading-relaxed text-steel-700">
        Para consultas sobre estos términos, tus datos personales o un reclamo:
    </p>
    <ul class="mt-4 space-y-2 text-sm text-steel-700">
        <li><span class="font-semibold text-navy-900">Negocio:</span> {{ $empresa['nombre'] }}</li>
        <li><span class="font-semibold text-navy-900">Dirección:</span> {{ $empresa['direccion'] }}</li>
        <li>
            <span class="font-semibold text-navy-900">Teléfono / WhatsApp:</span>
            <a href="tel:{{ preg_replace('/\s+/', '', $empresa['telefono']) }}" class="text-brand-blue-700 hover:text-brand-cyan-600 transition-colors">
                {{ $empresa['telefono'] }}
            </a>
        </li>
        <li>
            <span class="font-semibold text-navy-900">Correo:</span>
            <a href="mailto:{{ $empresa['email'] }}" class="text-brand-blue-700 hover:text-brand-cyan-600 transition-colors">
                {{ $empresa['email'] }}
            </a>
        </li>
        <li><span class="font-semibold text-navy-900">Horario:</span> {{ $empresa['horario'] }}</li>
    </ul>
</div>
