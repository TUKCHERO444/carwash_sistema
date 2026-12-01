@php
    $cuentasWebCount = $cuentasWebCount ?? 0;
    $enClientes = request()->routeIs('clientes.index');
    $enCuentasWeb = request()->routeIs('clientes.cuentasWeb');
@endphp

<nav class="mb-5 flex items-center gap-1 border-b border-main" aria-label="Secciones de clientes">
    <a href="{{ route('clientes.index') }}"
       @class([
           'inline-flex items-center gap-2 border-b-2 px-3 py-2 text-sm font-medium transition-colors',
           'border-blue-600 text-blue-600 dark:text-blue-400' => $enClientes,
           'border-transparent text-secondary hover:text-primary' => ! $enClientes,
       ])
       @if($enClientes) aria-current="page" @endif>
        Clientes
    </a>

    <a href="{{ route('clientes.cuentasWeb') }}"
       @class([
           'inline-flex items-center gap-2 border-b-2 px-3 py-2 text-sm font-medium transition-colors',
           'border-blue-600 text-blue-600 dark:text-blue-400' => $enCuentasWeb,
           'border-transparent text-secondary hover:text-primary' => ! $enCuentasWeb,
       ])
       @if($enCuentasWeb) aria-current="page" @endif>
        Cuentas web
        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-400">
            {{ $cuentasWebCount }}
        </span>
    </a>
</nav>
