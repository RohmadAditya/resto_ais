@props([
    'show' => 'open',
    'titleExpr' => null,
    'title' => '',
    'maxWidth' => '2xl',
])

@php
    $maxWidthClass = match ($maxWidth) {
        'md' => 'max-w-md',
        'lg' => 'max-w-lg',
        'xl' => 'max-w-xl',
        '3xl' => 'max-w-3xl',
        default => 'max-w-2xl',
    };
@endphp

<div
    x-show="{{ $show }}"
    x-cloak
    x-transition.opacity.duration.150ms
    @keydown.escape.window="{{ $show }} = false"
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs"
>
    <div
        @click.outside="{{ $show }} = false"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95 translate-y-1"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        class="w-full {{ $maxWidthClass }} max-h-[90vh] flex flex-col rounded-2xl bg-white border border-slate-200 shadow-2xl text-left overflow-hidden"
    >
        <div class="flex items-center justify-between gap-4 px-6 py-4 border-b border-slate-100 shrink-0 bg-white">
            <h3
                class="text-base font-bold text-slate-900 truncate"
                @if ($titleExpr) x-text="{{ $titleExpr }}" @endif
            >{{ $title }}</h3>
            <button
                type="button"
                @click="{{ $show }} = false"
                class="rounded-lg p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors shrink-0"
                aria-label="Tutup modal"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="px-6 py-5 overflow-y-auto flex-1">
            {{ $slot }}
        </div>
    </div>
</div>
