{{-- Interruptor con explicación. --}}
@php $id = 'campo-'.str_replace(['.', '[', ']'], '-', $ruta); @endphp
<label for="{{ $id }}" class="flex cursor-pointer items-start gap-3 rounded-xl border border-main bg-white p-3 dark:bg-slate-900">
    <input type="checkbox" id="{{ $id }}" data-campo="{{ $ruta }}" value="1"
           @checked((bool) ($valor ?? false))
           class="mt-0.5 h-5 w-5 rounded border-main dark:bg-slate-800 text-blue-600 focus:ring-blue-500">
    <span>
        <span class="block text-sm font-medium text-primary">{{ $etiqueta }}</span>
        @if ($ayuda ?? null)
            <span class="mt-0.5 block text-xs text-secondary">{{ $ayuda }}</span>
        @endif
    </span>
</label>
