@extends('layouts.app')

@section('title', 'Dashboard')
@section('breadcrumb', 'Dashboard — Ringkasan Performa')

@section('content')
<div class="space-y-6">
    {{-- Page Header (Nexora Style) --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Ringkasan Performa</h1>
            <p class="text-sm text-slate-500 mt-0.5">Pantau metrik operasional harian {{ $setting->restaurant_name }}.</p>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('pos.index') }}" class="inline-flex items-center gap-1.5 rounded-full bg-[#1E1B4B] hover:bg-[#27245C] text-white px-4 py-2 text-xs font-semibold shadow-xs transition-colors">
                <span>+ Buka Kasir (POS)</span>
            </a>
            <a href="{{ route('reports.index') }}" class="inline-flex items-center gap-1.5 rounded-full bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 px-4 py-2 text-xs font-semibold transition-colors">
                <span>Pusat Laporan</span>
            </a>
        </div>
    </div>

    {{-- Row 1: 4 KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        {{-- Card 1: Hero Midnight Indigo --}}
        <div class="relative overflow-hidden rounded-2xl bg-[#1E1B4B] p-5 text-white shadow-sm">
            <div class="absolute -right-8 -bottom-10 w-32 h-32 rounded-full bg-white/10 pointer-events-none"></div>
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-indigo-200">Omzet POS Hari Ini</span>
                <a href="{{ route('pos.history') }}" class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-xs transition-colors" title="Lihat Riwayat POS">
                    &#8599;
                </a>
            </div>
            <div class="text-2xl font-bold tracking-tight mt-3 tabular-nums">Rp {{ number_format($todayPosOmzet, 0, ',', '.') }}</div>
            <div class="mt-3 inline-flex items-center gap-1 rounded-full bg-emerald-400/15 px-2.5 py-1 text-[11px] font-medium text-emerald-300">
                <span>{{ $todayPosCount }} Transaksi POS Hari Ini</span>
            </div>
        </div>

        {{-- Card 2: Menu Aktif --}}
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Katalog Menu &amp; Paket</span>
                <a href="{{ route('master.menus.index') }}" class="w-7 h-7 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-xs transition-colors" title="Kelola Menu">
                    &#8599;
                </a>
            </div>
            <div class="text-2xl font-bold text-slate-900 mt-3 tabular-nums">{{ $activeMenuCount }} Item</div>
            <div class="mt-3 inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2.5 py-1 text-[11px] font-medium text-indigo-700">
                <span>{{ $activePaymentMethods->count() }} Metode Bayar Aktif</span>
            </div>
        </div>

        {{-- Card 3: Stok Menipis / Habis --}}
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Stok Porsi Kritis</span>
                <a href="{{ route('stok-porsi.index') }}" class="w-7 h-7 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-xs transition-colors" title="Kelola Stok Porsi">
                    &#8599;
                </a>
            </div>
            <div class="text-2xl font-bold text-slate-900 mt-3 tabular-nums">{{ $totalLowStockCount }} Menu</div>
            <div class="mt-3 inline-flex items-center gap-1 rounded-full {{ $totalLowStockCount > 0 ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700' }} px-2.5 py-1 text-[11px] font-medium">
                <span>{{ $totalLowStockCount > 0 ? 'Perlu Restock Dapur' : 'Semua Stok Aman' }}</span>
            </div>
        </div>

        {{-- Card 4: Pegawai & Supplier --}}
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Pegawai Aktif</span>
                @if (auth()->user()->role === 'owner')
                    <a href="{{ route('master.employees.index') }}" class="w-7 h-7 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-xs transition-colors" title="Kelola Pegawai">
                        &#8599;
                    </a>
                @endif
            </div>
            <div class="text-2xl font-bold text-slate-900 mt-3 tabular-nums">{{ $activeStaffCount }} Staf</div>
            <div class="mt-3 inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-600">
                <span>{{ $activeSuppliersCount }} Supplier Terdaftar</span>
            </div>
        </div>
    </div>

    {{-- Row 2: Chart + Pastel Task/Agenda List --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        {{-- Left: Bar Chart Card --}}
        <div class="lg:col-span-7 rounded-2xl bg-white border border-slate-200/80 p-5 shadow-2xs flex flex-col justify-between" x-data="{ range: '7d' }">
            <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
                <div>
                    <div class="text-sm font-semibold text-slate-900">Tren Pendapatan Kasir</div>
                    <div class="text-xl font-bold text-slate-900 mt-1 tabular-nums">Rp {{ number_format($sevenDayTotal, 0, ',', '.') }} <span class="text-xs font-normal text-slate-400">(7 Hari Terakhir)</span></div>
                </div>
                <div class="inline-flex items-center rounded-full bg-slate-100 p-1 text-xs">
                    <button @click="range = '1d'" :class="range === '1d' ? 'bg-[#1E1B4B] text-white' : 'text-slate-600 hover:text-slate-900'" class="px-3 py-1 rounded-full font-medium transition-colors">Hari Ini</button>
                    <button @click="range = '7d'" :class="range === '7d' ? 'bg-[#1E1B4B] text-white' : 'text-slate-600 hover:text-slate-900'" class="px-3 py-1 rounded-full font-medium transition-colors">7 Hari</button>
                    <button @click="range = '30d'" :class="range === '30d' ? 'bg-[#1E1B4B] text-white' : 'text-slate-600 hover:text-slate-900'" class="px-3 py-1 rounded-full font-medium transition-colors">30 Hari</button>
                </div>
            </div>

            <div class="relative h-56 w-full">
                <canvas id="revenueChart"></canvas>
            </div>

            <div class="flex items-center justify-between text-[11px] text-slate-400 mt-3 pt-3 border-t border-slate-100">
                <span>Periode Desember 2026</span>
                <span>PB1 Aktif: {{ $setting->pb1_enabled ? number_format($setting->pb1_rate, 0) . '%' : 'Nonaktif' }}</span>
            </div>
        </div>

        {{-- Right: Pastel-Tinted Action List (Nexora Reports Card Style) --}}
        <div class="lg:col-span-5 rounded-2xl bg-white border border-slate-200/80 p-5 shadow-2xs">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm font-semibold text-slate-900">Akses Cepat Operasional</h2>
                <a href="{{ route('master.menus.create') }}" class="rounded-full border border-slate-200 hover:bg-slate-50 px-3 py-1 text-xs font-medium text-slate-700 transition-colors">+ Menu</a>
            </div>

            <div class="space-y-2.5">
                <a href="{{ route('pos.index') }}" class="flex items-center justify-between rounded-xl bg-indigo-50/90 hover:bg-indigo-100/70 px-4 py-3 transition-colors">
                    <div>
                        <div class="text-xs font-semibold text-slate-900">Kasir Prasmanan (POS)</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">QRIS, Tunai, EDC, Transfer Bank</div>
                    </div>
                    <span class="w-7 h-7 rounded-full bg-white text-slate-700 flex items-center justify-center text-xs shadow-2xs">&#8599;</span>
                </a>

                <a href="{{ route('stok-porsi.index') }}" class="flex items-center justify-between rounded-xl bg-sky-50/90 hover:bg-sky-100/70 px-4 py-3 transition-colors">
                    <div>
                        <div class="text-xs font-semibold text-slate-900">Stok Porsi Harian</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">{{ $totalLowStockCount }} menu berada di batas minimum</div>
                    </div>
                    <span class="w-7 h-7 rounded-full bg-white text-slate-700 flex items-center justify-center text-xs shadow-2xs">&#8599;</span>
                </a>

                <a href="{{ route('reservasi.index') }}" class="flex items-center justify-between rounded-xl bg-emerald-50/90 hover:bg-emerald-100/70 px-4 py-3 transition-colors">
                    <div>
                        <div class="text-xs font-semibold text-slate-900">Reservasi &amp; Event</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Wedding, Arisan, Corporate Meeting</div>
                    </div>
                    <span class="w-7 h-7 rounded-full bg-white text-slate-700 flex items-center justify-center text-xs shadow-2xs">&#8599;</span>
                </a>

                <a href="{{ route('absensi.recap') }}" class="flex items-center justify-between rounded-xl bg-amber-50/90 hover:bg-amber-100/70 px-4 py-3 transition-colors">
                    <div>
                        <div class="text-xs font-semibold text-slate-900">Rekap Kehadiran &amp; Lembur</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Validasi selfie, GPS &amp; persetujuan lembur</div>
                    </div>
                    <span class="w-7 h-7 rounded-full bg-white text-slate-700 flex items-center justify-center text-xs shadow-2xs">&#8599;</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Row 3: Low Stock Table + Reservation Calendar Strip --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        {{-- Left: Low Stock Table --}}
        <div class="lg:col-span-6 rounded-2xl bg-white border border-slate-200/80 p-5 shadow-2xs">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm font-semibold text-slate-900">Peringatan Stok Porsi Menipis</h2>
                <a href="{{ route('master.menus.index') }}" class="rounded-full bg-indigo-50 text-[#1E1B4B] hover:bg-indigo-100 px-3 py-1 text-xs font-medium transition-colors">Lihat Semua</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-100 text-slate-400 font-medium">
                            <th class="pb-2.5">Menu</th>
                            <th class="pb-2.5">Kategori</th>
                            <th class="pb-2.5 text-right">Sisa Porsi</th>
                            <th class="pb-2.5 text-center">Status</th>
                            <th class="pb-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($lowStockItems as $item)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3 font-medium text-slate-800">{{ $item->name }}</td>
                                <td class="py-3 text-slate-500">{{ $item->category?->name ?? '-' }}</td>
                                <td class="py-3 text-right font-semibold tabular-nums">{{ $item->stock_qty }}</td>
                                <td class="py-3 text-center">
                                    @if ($item->stock_qty <= 0)
                                        <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-0.5 text-[11px] font-semibold text-rose-700">Habis</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700">Menipis</span>
                                    @endif
                                </td>
                                <td class="py-3 text-right">
                                    <a href="{{ route('master.menus.edit', $item) }}" class="text-slate-500 hover:text-[#1E1B4B] font-medium">Edit</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-400">Seluruh stok porsi menu dalam kondisi aman.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Right: Reservation Agenda Strip --}}
        <div class="lg:col-span-6 rounded-2xl bg-white border border-slate-200/80 p-5 shadow-2xs flex flex-col justify-between">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="text-xs font-medium text-slate-400">Jadwal Reservasi 7 Hari</div>
                    <div class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ $upcomingReservationsCount }} Acara</div>
                    <div class="text-xs text-slate-400 mt-0.5">Terisolasi dari omzet &amp; stok harian POS</div>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-200/70 px-3.5 py-2 text-xs">
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-slate-400">Tanggal:</span>
                        <span class="font-semibold text-slate-700">{{ now()->translatedFormat('d M Y') }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-4 mt-1">
                        <span class="text-slate-400">Sisa Piutang:</span>
                        <span class="font-semibold text-slate-700 tabular-nums">Rp {{ number_format($totalReservationReceivable, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-7 gap-2 mt-6 pt-4 border-t border-slate-100 text-center">
                @foreach (range(0, 6) as $offset)
                    @php
                        $day = now()->addDays($offset);
                        $hasEvent = in_array($day->format('Y-m-d'), $upcomingEventDates, true);
                    @endphp
                    <div class="rounded-xl py-2.5 px-1 relative {{ $offset === 0 ? 'bg-[#1E1B4B] text-white' : ($hasEvent ? 'bg-indigo-50 text-[#1E1B4B] border border-indigo-200' : 'bg-slate-50 text-slate-600') }}">
                        <div class="text-[11px] {{ $offset === 0 ? 'text-indigo-200' : 'text-slate-400' }}">{{ $day->translatedFormat('D') }}</div>
                        <div class="text-sm font-bold mt-1 tabular-nums">{{ $day->format('d') }}</div>
                        @if ($hasEvent)
                            <span class="w-1.5 h-1.5 rounded-full {{ $offset === 0 ? 'bg-emerald-400' : 'bg-[#1E1B4B]' }} mx-auto mt-1 block"></span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('revenueChart');
    if (!ctx || !window.Chart) return;

    new window.Chart(ctx, {
        type: 'bar',
        data: {
            labels: @json($chartLabels),
            datasets: [{
                label: 'Pendapatan (Rp)',
                data: @json($chartValues),
                backgroundColor: (context) => context.dataIndex === 2 ? '#1E1B4B' : '#312E81',
                borderRadius: 10,
                borderSkipped: false,
                barPercentage: 0.55,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (item) => 'Rp ' + Number(item.raw).toLocaleString('id-ID')
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    border: { display: false },
                    ticks: { color: '#64748B', font: { size: 11 } }
                },
                y: {
                    grid: { color: '#F1F5F9' },
                    border: { display: false },
                    ticks: {
                        color: '#94A3B8',
                        font: { size: 11 },
                        callback: (val) => 'Rp ' + (val / 1000000).toFixed(1) + 'jt'
                    }
                }
            }
        }
    });
});
</script>
@endpush
