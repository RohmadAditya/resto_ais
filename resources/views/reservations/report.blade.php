@extends('layouts.app')

@section('title', 'Laporan Reservasi')
@section('breadcrumb', 'Reservasi & Event / Laporan Reservasi')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Laporan Reservasi &amp; Event</h1>
            <p class="text-sm text-slate-500 mt-0.5">Analisis omzet event terpisah, kontribusi kategori, dan pengawasan piutang.</p>
        </div>
        <a href="{{ route('reservasi.report.export', ['start_date' => $startDate, 'end_date' => $endDate, 'category' => $categoryFilter]) }}"
           class="inline-flex items-center justify-center rounded-full bg-[#1E1B4B] hover:bg-[#27245C] text-white px-5 py-2.5 text-xs font-semibold transition-colors">
            Ekspor Laporan (CSV)
        </a>
    </div>

    {{-- Filter Periode & Kategori --}}
    <form method="GET" class="bg-white rounded-2xl border border-slate-200/80 p-4 flex flex-wrap items-end gap-3 shadow-2xs">
        <div>
            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Dari Tanggal</label>
            <input type="date" name="start_date" value="{{ $startDate }}" class="rounded-xl border border-slate-200 px-3 py-2 text-xs">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Sampai Tanggal</label>
            <input type="date" name="end_date" value="{{ $endDate }}" class="rounded-xl border border-slate-200 px-3 py-2 text-xs">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Kategori Acara</label>
            <select name="category" class="rounded-xl border border-slate-200 px-3 py-2 text-xs">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat }}" @selected($categoryFilter === $cat)>{{ $cat }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Terapkan Filter</button>
    </form>

    {{-- 6 KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <div class="rounded-2xl bg-[#1E1B4B] text-white p-5">
            <div class="text-xs text-indigo-200">Total Kontrak Reservasi</div>
            <div class="text-2xl font-bold mt-2 tabular-nums">Rp {{ number_format($totalContract, 0, ',', '.') }}</div>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
            <div class="text-xs text-slate-500">Realisasi Dana Masuk Neto (DP + Lunas - Refund)</div>
            <div class="text-2xl font-bold text-emerald-700 mt-2 tabular-nums">Rp {{ number_format($totalNetPaid, 0, ',', '.') }}</div>
            @if ($totalRefunded > 0)
                <div class="text-[11px] text-rose-600 mt-1">Total Refund: Rp {{ number_format($totalRefunded, 0, ',', '.') }}</div>
            @endif
        </div>
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
            <div class="text-xs text-slate-500">Sisa Piutang Pelunasan</div>
            <div class="text-2xl font-bold text-amber-600 mt-2 tabular-nums">Rp {{ number_format($totalRemaining, 0, ',', '.') }}</div>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
            <div class="text-xs text-slate-500">Total Acara Terlaksana</div>
            <div class="text-2xl font-bold text-slate-900 mt-2 tabular-nums">{{ $completedCount }} Acara</div>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
            <div class="text-xs text-slate-500">Total Pax Terlayani</div>
            <div class="text-2xl font-bold text-slate-900 mt-2 tabular-nums">{{ number_format($totalPax, 0, ',', '.') }} Pax</div>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
            <div class="text-xs text-slate-500">Rata-rata Nilai Kontrak</div>
            <div class="text-2xl font-bold text-slate-900 mt-2 tabular-nums">Rp {{ number_format($avgContract, 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        {{-- Kontribusi per Kategori Acara --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
            <h2 class="text-sm font-bold text-slate-900 mb-3">Kontribusi Kategori Acara</h2>
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-100 text-slate-400 font-semibold">
                        <th class="py-2">Kategori</th>
                        <th class="py-2 text-right">Acara</th>
                        <th class="py-2 text-right">Pax</th>
                        <th class="py-2 text-right">Total Kontrak</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($byCategory as $row)
                        <tr>
                            <td class="py-2.5 font-semibold text-slate-800">{{ $row['category'] }}</td>
                            <td class="py-2.5 text-right tabular-nums">{{ $row['count'] }}</td>
                            <td class="py-2.5 text-right tabular-nums">{{ $row['pax'] }}</td>
                            <td class="py-2.5 text-right font-bold tabular-nums">Rp {{ number_format($row['contract'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-slate-400">Belum ada data pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Tagihan Mendekati / Lewat Jatuh Tempo --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
            <h2 class="text-sm font-bold text-slate-900 mb-3">Tagihan Mendekati / Lewat Jatuh Tempo</h2>
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-100 text-slate-400 font-semibold">
                        <th class="py-2">Pemesan</th>
                        <th class="py-2">Jatuh Tempo</th>
                        <th class="py-2 text-right">Sisa Piutang</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($dueSoonReservations as $due)
                        <tr>
                            <td class="py-2.5 font-semibold text-slate-800">{{ $due->customer_name }} <span class="text-slate-400 font-normal">({{ $due->reservation_code }})</span></td>
                            <td class="py-2.5 text-rose-600 font-semibold tabular-nums">{{ $due->payment_due_date->format('d/m/Y') }}</td>
                            <td class="py-2.5 text-right font-bold tabular-nums">Rp {{ number_format($due->remainingBalance(), 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-6 text-center text-slate-400">Tidak ada tagihan jatuh tempo dalam waktu dekat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
