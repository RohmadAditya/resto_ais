@php
    $user = auth()->user();
    $role = $user->role;

    $isKasirOpen = request()->routeIs('pos.*');
    $isPembelianOpen = request()->routeIs('purchases.*');
    $isStokOpen = request()->routeIs('stok-porsi.*', 'waste.*');
    $isReservasiOpen = request()->routeIs('reservasi.*');
    $isSdmOpen = request()->routeIs('absensi.*', 'payroll.*');
    $isLaporanOpen = request()->routeIs('reports.*');
    $isAkuntansiOpen = request()->routeIs('accounting.*');
    $isMasterOpen = request()->routeIs('master.categories.*', 'master.reservation-categories.*', 'master.menus.*', 'master.suppliers.*', 'master.payment-methods.*', 'master.shifts.*');
    $isSettingOpen = request()->routeIs('settings.*', 'master.employees.*');
@endphp

<aside
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    class="fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-slate-200/80 flex flex-col transition-transform duration-200 ease-in-out lg:translate-x-0"
>
    {{-- Brand Header --}}
    <div class="h-16 px-5 flex items-center justify-between border-b border-slate-100 shrink-0">
        <a href="{{ $user->defaultRoute() }}" class="flex items-center gap-2.5">
            <img src="{{ asset('images/logo-bu-ais.jpg') }}" alt="Logo Bu Ais" class="w-10 h-10 rounded-lg object-contain bg-white border border-slate-100 shrink-0">
            <div>
                <span class="font-bold text-slate-900 tracking-tight text-base leading-none block">BU AIS</span>
                <span class="text-[10px] font-medium text-slate-400 tracking-wider uppercase">Prasmanan &amp; Café</span>
            </div>
        </a>
        <button @click="sidebarOpen = false" class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    {{-- Navigation --}}
    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1 text-sm">
        <div class="px-3 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Menu Utama</div>

        {{-- 1. Dashboard (Standalone - Owner & Supervisor) --}}
        @if (in_array($role, ['owner', 'supervisor']))
            <a href="{{ route('dashboard') }}"
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition-colors {{ request()->routeIs('dashboard') ? 'bg-[#5D3A1A] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                <span>Dashboard</span>
            </a>
        @endif

        {{-- Group 1: Kasir & Penjualan --}}
        @if (in_array($role, ['owner', 'supervisor', 'kasir']))
            <div x-data="{ open: {{ $isKasirOpen ? 'true' : 'false' }} }" class="pt-1">
                <button @click="open = !open" type="button" class="w-full flex items-center justify-between px-3.5 py-2 rounded-xl text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium transition-colors">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        <span>Kasir &amp; Penjualan</span>
                    </span>
                    <svg :class="open ? 'rotate-90' : ''" class="w-3.5 h-3.5 text-slate-400 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
                <div x-show="open" x-cloak class="mt-1 pl-9 pr-2 space-y-1">
                    <a href="{{ route('pos.index') }}" class="block px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('pos.index') ? 'bg-amber-50 text-[#5D3A1A] font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">Kasir (POS)</a>
                    <a href="{{ route('pos.history') }}" class="block px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('pos.history') ? 'bg-amber-50 text-[#5D3A1A] font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">Riwayat Transaksi &amp; Void</a>
                </div>
            </div>
        @endif

        {{-- Group 2: Pembelian --}}
        @if (in_array($role, ['owner', 'supervisor', 'gudang']))
            <div x-data="{ open: {{ $isPembelianOpen ? 'true' : 'false' }} }" class="pt-1">
                <button @click="open = !open" type="button" class="w-full flex items-center justify-between px-3.5 py-2 rounded-xl text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium transition-colors">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        <span>Pembelian</span>
                    </span>
                    <svg :class="open ? 'rotate-90' : ''" class="w-3.5 h-3.5 text-slate-400 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
                <div x-show="open" x-cloak class="mt-1 pl-9 pr-2 space-y-1">
                    <a href="{{ route('purchases.index') }}" class="block px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('purchases.index') ? 'bg-amber-50 text-[#5D3A1A] font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">Barang Datang</a>
                </div>
            </div>

            {{-- Group 3: Stok --}}
            <div x-data="{ open: {{ $isStokOpen ? 'true' : 'false' }} }" class="pt-1">
                <button @click="open = !open" type="button" class="w-full flex items-center justify-between px-3.5 py-2 rounded-xl text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium transition-colors">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                        <span>Stok</span>
                    </span>
                    <svg :class="open ? 'rotate-90' : ''" class="w-3.5 h-3.5 text-slate-400 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
                <div x-show="open" x-cloak class="mt-1 pl-9 pr-2 space-y-1">
                    <a href="{{ route('stok-porsi.index') }}" class="block px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('stok-porsi.index') ? 'bg-amber-50 text-[#5D3A1A] font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">Stok Porsi Menu</a>
                    <a href="{{ route('waste.index') }}" class="block px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('waste.index') ? 'bg-amber-50 text-[#5D3A1A] font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">Barang Rusak / Waste</a>
                </div>
            </div>
        @endif

        {{-- Group 3: Reservasi & Event --}}
        @if (in_array($role, ['owner', 'supervisor', 'pelayan']))
            <div x-data="{ open: {{ $isReservasiOpen ? 'true' : 'false' }} }" class="pt-1">
                <button @click="open = !open" type="button" class="w-full flex items-center justify-between px-3.5 py-2 rounded-xl text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium transition-colors">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span>Reservasi &amp; Event</span>
                    </span>
                    <svg :class="open ? 'rotate-90' : ''" class="w-3.5 h-3.5 text-slate-400 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
                <div x-show="open" x-cloak class="mt-1 pl-9 pr-2 space-y-1">
                    <a href="{{ route('reservasi.index') }}" class="block px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('reservasi.index') ? 'bg-amber-50 text-[#5D3A1A] font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">Daftar &amp; Jadwal</a>
                    <a href="{{ route('reservasi.payments') }}" class="block px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('reservasi.payments') ? 'bg-amber-50 text-[#5D3A1A] font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">Pembayaran &amp; Refund</a>
                    @if (in_array($role, ['owner', 'supervisor']))
                        <a href="{{ route('reservasi.report') }}" class="block px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('reservasi.report') ? 'bg-amber-50 text-[#5D3A1A] font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">Laporan Reservasi</a>
                    @endif
                </div>
            </div>
        @endif

        {{-- Group 4: SDM & Payroll --}}
        <div x-data="{ open: {{ $isSdmOpen ? 'true' : 'false' }} }" class="pt-1">
            <button @click="open = !open" type="button" class="w-full flex items-center justify-between px-3.5 py-2 rounded-xl text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium transition-colors">
                <span class="flex items-center gap-3">
                    <svg class="w-4 h-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>SDM &amp; Payroll</span>
                </span>
                <svg :class="open ? 'rotate-90' : ''" class="w-3.5 h-3.5 text-slate-400 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </button>
            <div x-show="open" x-cloak class="mt-1 pl-9 pr-2 space-y-1">
                <a href="{{ route('absensi.index') }}" class="block px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('absensi.index') ? 'bg-amber-50 text-[#5D3A1A] font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">Absensi Harian</a>
                @if (in_array($role, ['owner', 'supervisor']))
                    <a href="{{ route('absensi.recap') }}" class="block px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('absensi.recap') ? 'bg-amber-50 text-[#5D3A1A] font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">Rekap Kehadiran</a>
                @endif
                @if ($role === 'owner')
                    <a href="{{ route('payroll.index') }}" class="block px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('payroll.index') ? 'bg-amber-50 text-[#5D3A1A] font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">Payroll &amp; Slip Gaji</a>
                    <a href="{{ route('payroll.components') }}" class="block px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('payroll.components') ? 'bg-amber-50 text-[#5D3A1A] font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">Komponen Gaji</a>
                @endif
            </div>
        </div>

        {{-- Group 5: Laporan & Keuangan --}}
        @if (in_array($role, ['owner', 'supervisor']))
            <div x-data="{ open: {{ $isLaporanOpen ? 'true' : 'false' }} }" class="pt-1">
                <button @click="open = !open" type="button" class="w-full flex items-center justify-between px-3.5 py-2 rounded-xl text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium transition-colors">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Laporan &amp; Keuangan</span>
                    </span>
                    <svg :class="open ? 'rotate-90' : ''" class="w-3.5 h-3.5 text-slate-400 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
                <div x-show="open" x-cloak class="mt-1 pl-9 pr-2 space-y-1">
                    <a href="{{ route('reports.index') }}" class="block px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('reports.*') ? 'bg-amber-50 text-[#5D3A1A] font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">Pusat Laporan</a>
                </div>
            </div>
        @endif

        {{-- Section Divider --}}
        @if (in_array($role, ['owner', 'supervisor', 'gudang']))
            <div class="px-3 pt-4 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Administrasi</div>
        @endif

        {{-- Group 6: Akuntansi --}}
        @if (in_array($role, ['owner', 'supervisor']))
            <div x-data="{ open: {{ $isAkuntansiOpen ? 'true' : 'false' }} }" class="pt-1">
                <button @click="open = !open" type="button" class="w-full flex items-center justify-between px-3.5 py-2 rounded-xl text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium transition-colors">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Akuntansi</span>
                    </span>
                    <svg :class="open ? 'rotate-90' : ''" class="w-3.5 h-3.5 text-slate-400 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
                <div x-show="open" x-cloak class="mt-1 pl-9 pr-2 space-y-1">
                    <a href="{{ route('accounting.coa.index') }}" class="block px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('accounting.coa.*') ? 'bg-amber-50 text-[#5D3A1A] font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">Chart of Accounts</a>
                    <a href="{{ route('accounting.jurnal.index') }}" class="block px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('accounting.jurnal.*') ? 'bg-amber-50 text-[#5D3A1A] font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">Jurnal Umum</a>
                    <a href="{{ route('accounting.kasbank-penerimaan.index') }}" class="block px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('accounting.kasbank-penerimaan.*') ? 'bg-amber-50 text-[#5D3A1A] font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">Kasbank Penerimaan</a>
                    <a href="{{ route('accounting.kasbank-pembayaran.index') }}" class="block px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('accounting.kasbank-pembayaran.*') ? 'bg-amber-50 text-[#5D3A1A] font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">Kasbank Pembayaran</a>
                </div>
            </div>
        @endif

        {{-- Group 6: Master Data --}}
        @if (in_array($role, ['owner', 'supervisor', 'gudang']))
            <div x-data="{ open: {{ $isMasterOpen ? 'true' : 'false' }} }" class="pt-1">
                <button @click="open = !open" type="button" class="w-full flex items-center justify-between px-3.5 py-2 rounded-xl text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium transition-colors">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4"/></svg>
                        <span>Master Data</span>
                    </span>
                    <svg :class="open ? 'rotate-90' : ''" class="w-3.5 h-3.5 text-slate-400 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
                <div x-show="open" x-cloak class="mt-1 pl-9 pr-2 space-y-1">
                    @if (in_array($role, ['owner', 'supervisor']))
                        <a href="{{ route('master.categories.index') }}" class="block px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('master.categories.*') ? 'bg-amber-50 text-[#5D3A1A] font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">Kategori Menu</a>
                        <a href="{{ route('master.menus.index') }}" class="block px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('master.menus.*') ? 'bg-amber-50 text-[#5D3A1A] font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">Menu &amp; Paket</a>
                        <a href="{{ route('master.reservation-categories.index') }}" class="block px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('master.reservation-categories.*') ? 'bg-amber-50 text-[#5D3A1A] font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">Kategori Reservasi</a>
                    @endif
                    <a href="{{ route('master.suppliers.index') }}" class="block px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('master.suppliers.*') ? 'bg-amber-50 text-[#5D3A1A] font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">Data Supplier</a>
                    @if ($role === 'owner')
                        <a href="{{ route('master.payment-methods.index') }}" class="block px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('master.payment-methods.*') ? 'bg-amber-50 text-[#5D3A1A] font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">Metode Pembayaran</a>
                        <a href="{{ route('master.shifts.index') }}" class="block px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('master.shifts.*') ? 'bg-amber-50 text-[#5D3A1A] font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">Shift Kerja</a>
                    @endif
                </div>
            </div>
        @endif

        {{-- Group 7: Pengaturan --}}
        @if ($role === 'owner')
            <div x-data="{ open: {{ $isSettingOpen ? 'true' : 'false' }} }" class="pt-1">
                <button @click="open = !open" type="button" class="w-full flex items-center justify-between px-3.5 py-2 rounded-xl text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium transition-colors">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>Pengaturan</span>
                    </span>
                    <svg :class="open ? 'rotate-90' : ''" class="w-3.5 h-3.5 text-slate-400 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
                <div x-show="open" x-cloak class="mt-1 pl-9 pr-2 space-y-1">
                    <a href="{{ route('master.employees.index') }}" class="block px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('master.employees.*') ? 'bg-amber-50 text-[#5D3A1A] font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">Pegawai &amp; Hak Akses</a>
                    <a href="{{ route('settings.resto.edit') }}" class="block px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('settings.resto.*') ? 'bg-amber-50 text-[#5D3A1A] font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">Pengaturan Resto</a>
                </div>
            </div>
        @endif
    </nav>

    {{-- Bottom Profile Card (Nexora Style) --}}
    <div class="p-3.5 shrink-0">
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#5D3A1A] to-[#7C4F26] p-4 text-white shadow-md">
            <div class="absolute -right-6 -bottom-6 w-20 h-20 rounded-full bg-white/10 pointer-events-none"></div>
            <div class="text-[11px] font-medium text-amber-200">Outlet Pusat</div>
            <div class="font-semibold text-sm truncate mt-0.5">{{ $user->username }}</div>
            <div class="text-[11px] text-amber-300 mb-3">{{ $user->roleLabel() }}</div>
            <a href="{{ route('absensi.index') }}" class="inline-flex items-center justify-center w-full gap-1.5 rounded-xl bg-white/15 hover:bg-white/25 px-3 py-1.5 text-xs font-medium text-white transition-colors">
                <span>Absensi Saya</span>
                <span>&rarr;</span>
            </a>
        </div>
    </div>
</aside>
