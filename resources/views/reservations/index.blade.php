@extends('layouts.app')

@section('title', 'Daftar & Jadwal Reservasi')
@section('breadcrumb', 'Reservasi & Event / Daftar & Jadwal')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Daftar &amp; Jadwal Reservasi</h1>
            <p class="text-sm text-slate-500 mt-0.5">Pesanan acara terisolasi dari omzet &amp; stok harian POS.</p>
        </div>
        <a href="{{ route('reservasi.create') }}" class="inline-flex items-center justify-center rounded-full bg-[#1E1B4B] hover:bg-[#27245C] text-white px-5 py-2.5 text-xs font-semibold transition-colors">
            + Tambah Reservasi
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode, pemesan, telepon..."
                   class="w-full sm:w-64 rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:bg-white focus:border-[#1E1B4B] focus:outline-none">
            <select name="category" class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#1E1B4B] focus:outline-none">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>
                @endforeach
            </select>
            <select name="status" class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#1E1B4B] focus:outline-none">
                <option value="">Semua Status</option>
                @foreach (\App\Models\Reservation::STATUSES as $key => $label)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-100 text-slate-400 font-semibold">
                        <th class="py-3">Kode</th>
                        <th class="py-3">Pemesan</th>
                        <th class="py-3">Kategori</th>
                        <th class="py-3">Jadwal Acara</th>
                        <th class="py-3 text-right">Pax</th>
                        <th class="py-3 text-right">Nilai Kontrak</th>
                        <th class="py-3">Status Acara</th>
                        <th class="py-3">Piutang</th>
                        <th class="py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($reservations as $r)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3.5 font-mono text-slate-500">{{ $r->reservation_code }}</td>
                            <td class="py-3.5">
                                <div class="font-semibold text-slate-800">{{ $r->customer_name }}</div>
                                <div class="text-[11px] text-slate-400">{{ $r->customer_phone }}</div>
                            </td>
                            <td class="py-3.5 text-slate-600">{{ $r->event_category }}</td>
                            <td class="py-3.5 tabular-nums text-slate-700">
                                {{ $r->event_date->format('d/m/Y') }} &bull; {{ substr($r->event_time, 0, 5) }}
                            </td>
                            <td class="py-3.5 text-right tabular-nums">{{ $r->pax_count }}</td>
                            <td class="py-3.5 text-right font-bold tabular-nums text-slate-800">Rp {{ number_format($r->total_contract_value, 0, ',', '.') }}</td>
                            <td class="py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold
                                    {{ $r->status === 'completed' ? 'bg-emerald-50 text-emerald-700' : ($r->status === 'cancelled' ? 'bg-rose-50 text-rose-700' : 'bg-indigo-50 text-[#1E1B4B]') }}">
                                    {{ $r->statusLabel() }}
                                </span>
                            </td>
                            <td class="py-3.5 text-[11px] font-semibold text-slate-600">{{ $r->receivableStatus() }}</td>
                            <td class="py-3.5 text-right">
                                <a href="{{ route('reservasi.edit', $r) }}" class="inline-flex items-center rounded-lg bg-indigo-50 hover:bg-indigo-100 text-[#1E1B4B] px-3 py-1.5 font-semibold">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="py-8 text-center text-slate-400">Belum ada data reservasi acara.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $reservations->links() }}</div>
    </div>
</div>
@endsection
