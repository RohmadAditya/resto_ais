@php
    $user = auth()->user();
    $lowStockCount = \App\Models\MenuItem::where('type', 'single_portion')
        ->where('is_active', true)
        ->whereColumn('stock_qty', '<=', 'low_stock_threshold')
        ->count();
    $lowStockPreview = \App\Models\MenuItem::where('type', 'single_portion')
        ->where('is_active', true)
        ->whereColumn('stock_qty', '<=', 'low_stock_threshold')
        ->orderBy('stock_qty')
        ->limit(5)
        ->get();
@endphp

<header class="sticky top-0 z-30 h-16 bg-white/95 backdrop-blur-xs border-b border-slate-200/80 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
    <div class="flex items-center gap-3 flex-1 min-w-0">
        {{-- Mobile/Tablet Sidebar Toggle --}}
        <button @click="sidebarOpen = true" type="button" class="lg:hidden p-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>

        {{-- Search / Page Indicator --}}
        <div class="hidden sm:flex items-center gap-2.5 bg-slate-50 border border-slate-200/80 rounded-xl px-3.5 py-2 w-72">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <span class="text-xs text-slate-400 truncate flex-1">@yield('breadcrumb', 'Beranda Operasional')</span>
            <kbd class="text-[10px] font-medium text-slate-400 bg-white border border-slate-200 rounded px-1.5 py-0.5">&#8984;F</kbd>
        </div>
    </div>

    <div class="flex items-center gap-2.5">
        {{-- Notification Bell (Low Stock Alert) --}}
        <div class="relative" x-data="{ open: false }">
            <button @click="open = !open" type="button" class="relative p-2 rounded-xl border border-slate-200/80 text-slate-600 hover:bg-slate-50 transition-colors" title="Peringatan Stok Kritis">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                @if ($lowStockCount > 0)
                    <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-500 text-white text-[10px] font-bold flex items-center justify-center">
                        {{ $lowStockCount }}
                    </span>
                @endif
            </button>

            <div x-show="open" x-cloak @click.outside="open = false" class="absolute right-0 mt-2 w-72 rounded-2xl bg-white border border-slate-200 shadow-lg py-2 z-50">
                <div class="px-4 py-2 border-b border-slate-100 flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-800">Peringatan Stok Kritis</span>
                    <span class="text-[11px] font-medium text-rose-600">{{ $lowStockCount }} item</span>
                </div>
                <div class="max-h-60 overflow-y-auto divide-y divide-slate-100">
                    @forelse ($lowStockPreview as $item)
                        <div class="px-4 py-2.5 flex items-center justify-between text-xs">
                            <span class="font-medium text-slate-700 truncate pr-2">{{ $item->name }}</span>
                            <span class="shrink-0 font-semibold {{ $item->stock_qty === 0 ? 'text-rose-600' : 'text-amber-600' }}">
                                {{ $item->stock_qty }} porsi
                            </span>
                        </div>
                    @empty
                        <div class="px-4 py-4 text-xs text-slate-400 text-center">Semua stok porsi aman.</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Profile Dropdown --}}
        <div class="relative" x-data="{ open: false }">
            <button @click="open = !open" type="button" class="flex items-center gap-2.5 pl-2 pr-2.5 py-1.5 rounded-xl hover:bg-slate-50 border border-transparent hover:border-slate-200/80 transition-colors">
                <div class="w-8 h-8 rounded-full bg-[#5D3A1A] text-white text-xs font-semibold flex items-center justify-center shrink-0">
                    {{ $user->initials() }}
                </div>
                <div class="hidden sm:block text-left">
                    <div class="text-xs font-semibold text-slate-800 leading-tight">{{ $user->username }}</div>
                    <div class="text-[11px] text-slate-400 leading-tight">{{ $user->roleLabel() }}</div>
                </div>
                <svg class="w-4 h-4 text-slate-400 hidden sm:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </button>

            <div x-show="open" x-cloak @click.outside="open = false" class="absolute right-0 mt-2 w-52 rounded-2xl bg-white border border-slate-200 shadow-lg py-1.5 z-50 text-xs">
                <div class="px-4 py-2 border-b border-slate-100 sm:hidden">
                    <div class="font-semibold text-slate-800">{{ $user->username }}</div>
                    <div class="text-slate-400">{{ $user->roleLabel() }}</div>
                </div>
                <a href="{{ route('profile.index') }}" class="flex items-center gap-2 px-4 py-2 text-slate-700 hover:bg-slate-50">Profil Saya &amp; Ubah Sandi</a>
                <a href="{{ route('absensi.index') }}" class="flex items-center gap-2 px-4 py-2 text-slate-700 hover:bg-slate-50">Absensi Saya</a>
                <div class="my-1 border-t border-slate-100"></div>
                <form method="POST" action="{{ route('logout') }}" data-no-guard="true">
                    @csrf
                    <button type="submit" class="w-full text-left px-4 py-2 text-rose-600 hover:bg-rose-50 font-medium">Keluar (Logout)</button>
                </form>
            </div>
        </div>
    </div>
</header>
