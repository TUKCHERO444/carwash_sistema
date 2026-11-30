@php
    // Misma identidad que el sitio público: logo/favicon configurados en el
    // panel (Cloudinary) y, si no hay valor, los defaults de SitioDefaults.
    $sitio = $sitio ?? app(\App\Services\Sitio\SitioWebService::class);
    $identidad = $sitio->ajuste('identidad') ?: [];
    $logoAcceso = $identidad['logo'] ?? \App\Services\Sitio\SitioDefaults::LOGO_URL;
    $nombreSitio = $identidad['nombre'] ?? config('app.name', 'Carwash El Chinito');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Acceso al panel · {{ $nombreSitio }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.favicon')
    @include('partials.theme-script')
</head>
<body class="min-h-dvh bg-slate-100 text-slate-900 antialiased transition-colors duration-300 dark:bg-background-dark dark:text-text-primary-dark">

    <main class="grid min-h-dvh lg:grid-cols-[1.08fr_1fr]">

        {{-- ─────────────────────────────────────────────────────────────
             Panel de marca: en escritorio ocupa algo más de la mitad.
             En móvil se oculta y el logo aparece sobre el formulario.
             ───────────────────────────────────────────────────────────── --}}
        <section class="auth-visual relative hidden overflow-hidden lg:flex lg:flex-col lg:justify-between lg:p-10 xl:p-14">

            {{-- Brillos decorativos --}}
            <div class="pointer-events-none absolute -left-24 -top-24 h-80 w-80 rounded-full bg-brand-cyan-500/20 blur-3xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-32 -right-20 h-96 w-96 rounded-full bg-brand-blue-600/25 blur-3xl" aria-hidden="true"></div>

            <div class="relative z-10">
                <img
                    src="{{ $logoAcceso }}"
                    alt="{{ $nombreSitio }}"
                    class="h-24 w-auto drop-shadow-[0_2px_6px_rgba(0,0,0,0.35)] xl:h-28"
                    width="560"
                    height="246"
                >
            </div>

            <div class="relative z-10 max-w-lg py-10">
                <p class="text-xs font-semibold uppercase tracking-[0.28em] text-brand-cyan-400">
                    Panel operativo
                </p>
                <p class="mt-4 text-3xl font-semibold leading-tight text-white xl:text-4xl">
                    Todo el control de tu carwash, en un solo lugar.
                </p>
                <p class="mt-4 text-base leading-relaxed text-slate-300">
                    Ventas, caja, inventario, lavados y reportes con la información al día.
                </p>

                <ul class="mt-8 space-y-4 text-sm text-slate-200">
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-7 w-7 flex-none items-center justify-center rounded-full bg-brand-cyan-500/15 text-brand-cyan-400 ring-1 ring-brand-cyan-500/30">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m5 13 4 4L19 7"/>
                            </svg>
                        </span>
                        Cobros, caja y tickets en tiempo real.
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-7 w-7 flex-none items-center justify-center rounded-full bg-brand-cyan-500/15 text-brand-cyan-400 ring-1 ring-brand-cyan-500/30">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m5 13 4 4L19 7"/>
                            </svg>
                        </span>
                        Control de stock, compras y kardex.
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-7 w-7 flex-none items-center justify-center rounded-full bg-brand-cyan-500/15 text-brand-cyan-400 ring-1 ring-brand-cyan-500/30">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m5 13 4 4L19 7"/>
                            </svg>
                        </span>
                        Reportes y auditoría para decidir mejor.
                    </li>
                </ul>
            </div>

            <div class="relative z-10 flex items-center gap-2 text-xs text-slate-400">
                <svg class="h-4 w-4 text-brand-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3l7 3v5c0 5-3 8-7 10-4-2-7-5-7-10V6l7-3Z"/>
                </svg>
                <span>© {{ now()->year }} {{ $nombreSitio }} · Acceso restringido</span>
            </div>
        </section>

        {{-- ─────────────────────────────────────────────────────────────
             Formulario de acceso
             ───────────────────────────────────────────────────────────── --}}
        <section class="auth-form-panel relative flex min-h-dvh flex-col bg-white transition-colors duration-300 dark:bg-surface-dark">

            <button
                data-theme-toggle
                type="button"
                aria-label="Cambiar tema"
                class="absolute right-4 top-4 inline-flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white/80 text-slate-500 shadow-sm backdrop-blur transition-colors hover:text-blue-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 lg:right-6 lg:top-6 dark:border-border-dark dark:bg-slate-800/70 dark:text-slate-400 dark:hover:text-blue-400"
            >
                <svg data-theme-icon="dark" class="hidden h-5 w-5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                    <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"></path>
                </svg>
                <svg data-theme-icon="light" class="hidden h-5 w-5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                    <path d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z"></path>
                </svg>
            </button>

            {{-- Franja de marca para móvil: replica el navbar público para que
                 el PNG transparente no quede sobre el blanco del formulario. --}}
            <div class="relative flex items-center justify-center overflow-hidden border-b border-white/10 bg-slate-950 px-4 py-4 lg:hidden">
                <div class="pointer-events-none absolute -right-8 -top-10 h-32 w-32 rounded-full bg-brand-cyan-500/20 blur-2xl" aria-hidden="true"></div>
                <img
                    src="{{ $logoAcceso }}"
                    alt="{{ $nombreSitio }}"
                    class="relative z-10 h-12 w-auto drop-shadow-[0_2px_6px_rgba(0,0,0,0.35)] sm:h-14"
                    width="560"
                    height="246"
                >
            </div>

            <div class="flex flex-1 items-center justify-center px-4 py-10 sm:px-6 lg:px-10 lg:py-12">
                <div class="w-full max-w-md">
                    @yield('content')
                </div>
            </div>
        </section>
    </main>

</body>
</html>
