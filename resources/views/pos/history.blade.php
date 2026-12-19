@extends('layouts.app')

@section('title', 'Riwayat Transaksi & Void')
@section('breadcrumb', 'Kasir & Penjualan / Riwayat Transaksi & Void')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Riwayat Transaksi &amp; Void</h1>
            <p class="text-sm text-slate-500 mt-0.5">Omzet POS Bersih Hari Ini: <strong class="text-[#1E1B4B] tabular-nums">Rp {{ number_format($todayNetOmzet, 0, ',', '.') }}</strong></p>
        </div>
        <a href="{{ route('pos.index') }}" class="inline-flex items-center justify-center rounded-full bg-[#1E1B4B] hover:bg-[#27245C] text-white px-5 py-2.5 text-xs font-semibold transition-colors">
            + Transaksi Baru
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode transaksi..."
                   class="w-full sm:w-56 rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:bg-white focus:border-[#1E1B4B] focus:outline-none">
            <input type="date" name="date" value="{{ request('date') }}" class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#1E1B4B] focus:outline-none">
            <select name="status" class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#1E1B4B] focus:outline-none">
                <option value="">Semua Status</option>
                <option value="completed" @selected(request('status') === 'completed')>Selesai</option>
                <option value="void" @selected(request('status') === 'void')>Void</option>
            </select>
            <button type="submit" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-100 text-slate-400 font-semibold">
                        <th class="py-3">Kode Transaksi</th>
                        <th class="py-3">Waktu</th>
                        <th class="py-3">Kasir</th>
                        <th class="py-3">Metode</th>
                        <th class="py-3 text-right">Grand Total</th>
                        <th class="py-3">Status</th>
                        <th class="py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($transactions as $tx)
                        <tr class="hover:bg-slate-50/70" x-data="{ voidModal: false }">
                            <td class="py-3.5 font-mono font-semibold text-slate-800">{{ $tx->transaction_code }}</td>
                            <td class="py-3.5 text-slate-500 tabular-nums">{{ $tx->created_at->format('d/m/Y H:i') }}</td>
                            <td class="py-3.5 text-slate-600">{{ $tx->cashier?->name ?? '-' }}</td>
                            <td class="py-3.5 text-slate-600">{{ $tx->payment_method_name_snapshot }}</td>
                            <td class="py-3.5 text-right font-bold tabular-nums text-slate-800">Rp {{ number_format($tx->grand_total, 0, ',', '.') }}</td>
                            <td class="py-3.5">
                                @if ($tx->status === 'completed')
                                    <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">Selesai</span>
                                @else
                                    <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-0.5 text-[11px] font-semibold text-rose-700" title="{{ $tx->void_reason }}">Void</span>
                                @endif
                            </td>
                            <td class="py-3.5 text-right space-x-1.5">
                                <a href="{{ route('pos.receipt', $tx) }}" class="inline-flex items-center rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 px-2.5 py-1 font-semibold">Cetak Struk</a>
                                @if ($tx->status === 'completed' && in_array(auth()->user()->role, ['owner', 'supervisor']))
                                    <button @click="voidModal = true" type="button" class="inline-flex items-center rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 px-2.5 py-1 font-semibold">Void</button>
                                @endif

                                {{-- Modal Void --}}
                                <div x-show="voidModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 text-left">
                                    <div @click.outside="voidModal = false" class="w-full max-w-md rounded-2xl bg-white border border-slate-200 p-6 shadow-xl">
                                        <h3 class="text-base font-bold text-slate-900">Void Transaksi {{ $tx->transaction_code }}</h3>
                                        <p class="text-xs text-slate-500 mt-1">Pembatalan transaksi akan memotong omzet harian dan mengembalikan stok porsi secara otomatis.</p>
                                        <form method="POST" action="{{ route('pos.void', $tx) }}" class="mt-4 space-y-3">
                                            @csrf
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700 mb-1">Alasan Void <span class="text-rose-500">*</span></label>
                                                <input type="text" name="void_reason" required minlength="3" placeholder="Misal: Salah input menu" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-[#1E1B4B] focus:outline-none">
                                            </div>
                                            <div class="flex justify-end gap-2 pt-2">
                                                <button @click="voidModal = false" type="button" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600">Batal</button>
                                                <button type="submit" data-loading-text="Memproses..." class="rounded-xl bg-rose-600 hover:bg-rose-700 text-white px-4 py-2 text-xs font-semibold">Konfirmasi Void</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-slate-400">Belum ada riwayat transaksi POS.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $transactions->links() }}</div>
    </div>
</div>
@endsection
