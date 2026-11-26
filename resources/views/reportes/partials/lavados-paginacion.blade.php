{{-- Pie de paginación de una sección del reporte de lavados.
     Los botones llevan data-pagina para que resources/js/reportes/lavados.js
     recargue solo el bloque al que pertenecen, sin refrescar la vista. --}}
@php
    $actual = $filas->currentPage();
    $primera = max(1, $actual - 2);
    $ultima = min($filas->lastPage(), $actual + 2);
    $claseBoton = 'inline-flex items-center justify-center h-9 min-w-9 px-3 rounded-lg border text-sm font-medium transition-colors disabled:opacity-40 disabled:cursor-not-allowed';
@endphp

<div class="px-6 py-4 border-t border-main flex flex-wrap items-center justify-between gap-3">
    <p class="text-xs text-secondary">
        @if($filas->count() > 0)
            Mostrando {{ number_format($filas->firstItem()) }}–{{ number_format($filas->lastItem()) }} de {{ number_format($filas->total()) }}
        @elseif($filas->total() > 0)
            Sin registros en esta página · {{ number_format($filas->total()) }} en total
        @else
            Sin registros
        @endif
    </p>

    @if($filas->hasPages())
        <nav class="flex items-center gap-1" aria-label="Páginas de la sección">
            <button type="button"
                    data-pagina="{{ $actual - 1 }}"
                    @disabled($filas->onFirstPage())
                    class="{{ $claseBoton }} border-main text-secondary hover:text-primary hover:bg-gray-50 dark:hover:bg-slate-800/50">
                Anterior
            </button>

            @for($pagina = $primera; $pagina <= $ultima; $pagina++)
                <button type="button"
                        data-pagina="{{ $pagina }}"
                        @class([
                            $claseBoton,
                            'bg-blue-600 border-blue-600 text-white' => $pagina === $actual,
                            'border-main text-secondary hover:text-primary hover:bg-gray-50 dark:hover:bg-slate-800/50' => $pagina !== $actual,
                        ])
                        @if($pagina === $actual) aria-current="page" @endif>
                    {{ $pagina }}
                </button>
            @endfor

            <button type="button"
                    data-pagina="{{ $actual + 1 }}"
                    @disabled(! $filas->hasMorePages())
                    class="{{ $claseBoton }} border-main text-secondary hover:text-primary hover:bg-gray-50 dark:hover:bg-slate-800/50">
                Siguiente
            </button>
        </nav>
    @endif
</div>
