@extends('layouts.app')

@section('content')
<div class="p-4 sm:p-6">

    {{-- Flash messages --}}
    @if(session('success'))
        <div role="alert" class="mb-4 px-4 py-3 rounded-lg bg-green-100 text-green-800 border border-green-200 text-sm">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div role="alert" class="mb-4 px-4 py-3 rounded-lg bg-red-100 text-red-800 border border-red-200 text-sm">
            {{ session('error') }}
        </div>
    @endif

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-6">
        <h1 class="text-2xl font-semibold text-gray-800 dark:text-text-primary-dark">Editar usuario</h1>
        <a href="{{ route('users.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Volver
        </a>
    </div>

    {{-- Form --}}
    <div class="bg-surface rounded-lg border border-main p-6 max-w-lg">
        <form id="form-usuario" action="{{ route('users.update', $user) }}" method="POST" novalidate>
            @csrf
            @method('PUT')

            {{-- Nombre --}}
            <div class="mb-5">
                <label for="name" class="label-main mb-1">
                    Nombre <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name', $user->name) }}"
                    autocomplete="name"
                    maxlength="20"
                    required
                    data-filter="letters"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('name') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                    placeholder="Nombre completo"
                >
                <p class="mt-1 text-xs text-secondary">Solo letras. Máximo 20 caracteres.</p>
                @error('name')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Email --}}
            <div class="mb-5">
                <label for="email" class="label-main mb-1">
                    Correo electrónico <span class="text-red-500">*</span>
                </label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email', $user->email) }}"
                    autocomplete="email"
                    required
                    data-validate-email
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('email') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                    placeholder="correo@ejemplo.com"
                >
                <p class="mt-1 text-xs text-secondary">Formato válido: nombre@dominio (ej. gmail.com, hotmail.com).</p>
                @error('email')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Contraseña --}}
            @php
                $passwordBloqueada = ! $errors->has('password') && ! $errors->has('password_confirmation');
            @endphp
            <div class="mb-5" data-password-policy>
                <label for="password" class="label-main mb-1">
                    Contraseña
                </label>
                <div class="relative">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        autocomplete="new-password"
                        minlength="12"
                        maxlength="64"
                        @disabled($passwordBloqueada)
                        class="w-full pl-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main disabled:opacity-60 disabled:cursor-not-allowed
                               {{ $passwordBloqueada ? 'pr-24' : 'pr-12' }}
                               {{ $errors->has('password') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                        placeholder="Mínimo 12 caracteres, con mayúscula, minúscula, número y símbolo"
                    >
                    <button
                        type="button"
                        data-password-toggle="password"
                        data-password-eye
                        aria-label="Mostrar contraseña"
                        aria-pressed="false"
                        class="{{ $passwordBloqueada ? 'hidden' : '' }} absolute inset-y-0 right-0 flex w-10 items-center justify-center rounded-r-lg text-gray-400 hover:text-gray-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-blue-500 dark:text-text-secondary-dark dark:hover:text-text-primary-dark"
                    >
                        <svg data-password-icon="show" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/>
                            <circle cx="12" cy="12" r="3" stroke-width="1.8"/>
                        </svg>
                        <svg data-password-icon="hide" class="hidden h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m3 3 18 18M10.6 6.1A9.8 9.8 0 0 1 12 6c6 0 9.5 6 9.5 6a17 17 0 0 1-3.3 3.9M6.2 6.7A16.9 16.9 0 0 0 2.5 12S6 18 12 18a9.9 9.9 0 0 0 4.3-1"/>
                        </svg>
                    </button>
                    @if($passwordBloqueada)
                        <button
                            type="button"
                            data-password-cambiar
                            aria-label="Habilitar el cambio de contraseña"
                            class="absolute right-2 top-1/2 -translate-y-1/2 rounded-md border border-main bg-gray-100 dark:bg-slate-800 px-2.5 py-1 text-xs font-medium text-gray-700 dark:text-text-primary-dark hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors"
                        >
                            Cambiar
                        </button>
                    @endif
                </div>
                <p data-password-ayuda class="mt-1 text-xs text-gray-500">
                    {{ $passwordBloqueada ? 'Pulsa “Cambiar” para definir una nueva contraseña.' : 'Dejar en blanco para conservar la contraseña actual' }}
                </p>
                <ul class="mt-2 grid grid-cols-1 gap-1 text-xs text-secondary sm:grid-cols-2">
                    <li data-password-requisito="length">Mínimo 12 caracteres</li>
                    <li data-password-requisito="uppercase">Una mayúscula</li>
                    <li data-password-requisito="lowercase">Una minúscula</li>
                    <li data-password-requisito="number">Un número</li>
                    <li data-password-requisito="symbol">Un símbolo (!@#$%...)</li>
                </ul>
                <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                    <div data-password-fuerza-barra class="h-full rounded-full transition-all bg-slate-400" style="width: 0%"></div>
                </div>
                <p data-password-fuerza-texto class="mt-1 text-xs text-secondary" aria-live="polite">
                    Ingresa una contraseña para evaluar su fortaleza.
                </p>
                @error('password')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Confirmación de contraseña --}}
            <div class="mb-5">
                <label for="password_confirmation" class="label-main mb-1">
                    Confirmar contraseña
                </label>
                <div class="relative">
                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        autocomplete="new-password"
                        minlength="12"
                        maxlength="64"
                        @disabled($passwordBloqueada)
                        class="w-full pl-3 pr-12 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main disabled:opacity-60 disabled:cursor-not-allowed
                               {{ $errors->has('password_confirmation') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                        placeholder="Repite la contraseña"
                    >
                    <button
                        type="button"
                        data-password-toggle="password_confirmation"
                        data-password-eye
                        aria-label="Mostrar contraseña"
                        aria-pressed="false"
                        class="{{ $passwordBloqueada ? 'hidden' : '' }} absolute inset-y-0 right-0 flex w-10 items-center justify-center rounded-r-lg text-gray-400 hover:text-gray-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-blue-500 dark:text-text-secondary-dark dark:hover:text-text-primary-dark"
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
                <p data-password-coincide class="mt-1 hidden text-xs" aria-live="polite"></p>
                @error('password_confirmation')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Rol --}}
            @php
                $esPropio = $user->is(auth()->user());
                $currentRole = old('role', $user->getRoleNames()->first());
            @endphp
            <div class="mb-6">
                <label for="role" class="label-main mb-1">
                    Rol <span class="text-red-500">*</span>
                </label>
                <select
                    id="role"
                    name="role"
                    required
                    @disabled($esPropio)
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main disabled:opacity-60 disabled:cursor-not-allowed
                           {{ $errors->has('role') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                >
                    <option value="">Selecciona un rol</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->name }}" {{ $currentRole === $role->name ? 'selected' : '' }}>
                            {{ $role->name }}
                        </option>
                    @endforeach
                </select>
                @if($esPropio)
                    <input type="hidden" name="role" value="{{ $currentRole }}">
                    <p class="mt-1 text-xs text-secondary">No puedes cambiar tu propio rol.</p>
                @endif
                @error('role')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Submit --}}
            <div class="flex items-center gap-3">
                <button
                    type="submit"
                    aria-label="Guardar cambios del usuario"
                    class="inline-flex items-center gap-2 px-5 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    Guardar cambios
                </button>
                <a href="{{ route('users.index') }}"
                   class="px-5 py-2 text-sm font-medium text-gray-600 dark:text-text-secondary-dark hover:text-gray-900 dark:hover:text-text-primary-dark transition-colors">
                    Cancelar
                </a>
            </div>

        </form>
    </div>

</div>
@vite(['resources/js/users/validate.js', 'resources/js/auth/password-toggle.js'])
@endsection
