@extends('layouts.auth-acceso')

@section('content')
    <div class="mb-8">
        <span class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-500 dark:border-border-dark dark:bg-slate-800/60 dark:text-slate-400">
            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
            Acceso al panel
        </span>

        <h1 class="mt-4 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl dark:text-text-primary-dark">
            Iniciar sesión
        </h1>
        <p class="mt-2 text-sm leading-relaxed text-slate-500 dark:text-text-secondary-dark">
            Ingresa con tu cuenta del local para administrar ventas, caja e inventario.
        </p>
    </div>

    @include('partials.bloqueo-intentos')

    <form action="{{ route('login') }}" method="POST" novalidate>
        @csrf

        {{-- Campo: Correo electrónico --}}
        <div class="mb-5">
            <label for="email" class="mb-2 block text-sm font-medium text-slate-700 dark:text-text-secondary-dark">
                Correo electrónico
            </label>

            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400 dark:text-slate-500" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6h16v12H4V6Zm0 0 8 6 8-6"/>
                    </svg>
                </span>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email') }}"
                    autocomplete="email"
                    inputmode="email"
                    placeholder="tu@correo.com"
                    @error('email') aria-describedby="email-error" aria-invalid="true" @enderror
                    class="input-main h-12 w-full rounded-xl border pl-11 pr-4 text-sm shadow-sm transition placeholder:text-slate-400 focus:outline-none focus:ring-2 dark:placeholder:text-slate-500
                        {{ $errors->has('email') ? 'input-error' : '' }}"
                >
            </div>

            @if (! session('bloqueo_hasta'))
                @error('email')
                    <p id="email-error" role="alert" class="mt-2 flex items-start gap-1.5 text-xs text-red-600 dark:text-red-400">
                        <svg class="mt-px h-3.5 w-3.5 flex-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v5m0 3h.01M10.3 3.9 2.4 17.4A2 2 0 0 0 4.1 20h15.8a2 2 0 0 0 1.7-2.6L13.7 3.9a2 2 0 0 0-3.4 0Z"/>
                        </svg>
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            @endif
        </div>

        {{-- Campo: Contraseña --}}
        <div class="mb-6">
            <label for="password" class="mb-2 block text-sm font-medium text-slate-700 dark:text-text-secondary-dark">
                Contraseña
            </label>

            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400 dark:text-slate-500" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 10V7a5 5 0 0 1 10 0v3M5 10h14v10H5V10Z"/>
                    </svg>
                </span>

                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="current-password"
                    placeholder="Ingresa tu contraseña"
                    @error('password') aria-describedby="password-error" aria-invalid="true" @enderror
                    class="input-main h-12 w-full rounded-xl border pl-11 pr-12 text-sm shadow-sm transition placeholder:text-slate-400 focus:outline-none focus:ring-2 dark:placeholder:text-slate-500
                        {{ $errors->has('password') ? 'input-error' : '' }}"
                >

                <button
                    type="button"
                    data-password-toggle="password"
                    aria-label="Mostrar contraseña"
                    aria-pressed="false"
                    class="absolute inset-y-0 right-0 flex w-12 items-center justify-center rounded-r-xl text-slate-400 transition-colors hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-blue-500 dark:text-slate-500 dark:hover:text-slate-300"
                >
                    <svg data-password-icon="show" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/>
                        <circle cx="12" cy="12" r="3" stroke-width="1.8"/>
                    </svg>
                    <svg data-password-icon="hide" class="hidden h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m3 3 18 18M10.6 6.1A9.8 9.8 0 0 1 12 6c6 0 9.5 6 9.5 6a17 17 0 0 1-3.3 3.9M6.2 6.7A16.9 16.9 0 0 0 2.5 12S6 18 12 18a9.9 9.9 0 0 0 4.3-1"/>
                    </svg>
                </button>
            </div>

            @error('password')
                <p id="password-error" role="alert" class="mt-2 flex items-start gap-1.5 text-xs text-red-600 dark:text-red-400">
                    <svg class="mt-px h-3.5 w-3.5 flex-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v5m0 3h.01M10.3 3.9 2.4 17.4A2 2 0 0 0 4.1 20h15.8a2 2 0 0 0 1.7-2.6L13.7 3.9a2 2 0 0 0-3.4 0Z"/>
                    </svg>
                    <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        {{-- Botón de envío --}}
        <button
            type="submit"
            class="group inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 text-sm font-semibold text-white shadow-lg shadow-blue-600/20 transition-all duration-200 hover:bg-blue-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-500/30 active:scale-[0.99] dark:shadow-blue-950/40"
        >
            Iniciar sesión
            <svg class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/>
            </svg>
        </button>
    </form>

    <div class="mt-8 flex items-center gap-3 text-[11px] font-medium uppercase tracking-[0.16em] text-slate-400 dark:text-slate-500">
        <span class="h-px flex-1 bg-slate-200 dark:bg-border-dark"></span>
        <span>Acceso de clientes</span>
        <span class="h-px flex-1 bg-slate-200 dark:bg-border-dark"></span>
    </div>

    <a
        href="{{ route('cuenta.login') }}"
        class="mt-4 inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition-colors hover:border-slate-400 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 dark:border-border-dark dark:bg-slate-800/40 dark:text-text-secondary-dark dark:hover:bg-slate-800"
    >
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM12 14a7 7 0 0 0-7 7h14a7 7 0 0 0-7-7Z"/>
        </svg>
        Ingresar a mi cuenta de cliente
    </a>

    <div class="mt-8 flex flex-col items-center gap-2 text-center text-xs text-slate-400 dark:text-slate-500">
        <p class="inline-flex items-center gap-1.5">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3l7 3v5c0 5-3 8-7 10-4-2-7-5-7-10V6l7-3Z"/>
            </svg>
            Conexión segura · Solo personal autorizado
        </p>
        <a href="{{ route('inicio') }}" class="font-medium text-slate-500 transition-colors hover:text-blue-600 dark:text-slate-400 dark:hover:text-blue-400">
            Volver al sitio web
        </a>
    </div>

    @vite(['resources/js/auth/retry-countdown.js', 'resources/js/auth/password-toggle.js'])
@endsection
