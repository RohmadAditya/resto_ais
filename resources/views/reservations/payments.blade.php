@extends('layouts.app')

@section('title', 'Pembayaran, Pelunasan & Refund')
@section('breadcrumb', 'Reservasi & Event / Pembayaran & Refund')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Pembayaran, Pelunasan &amp; Refund</h1>
            <p class="text-sm text-slate-500 mt-0.5">
                @if ($canMutate)
                    Pengawasan piutang DP, pelunasan, dan refund pembatalan reservasi acara.
                @else
                    Mode Lihat Status (Read-Only): Pantau status DP dan pelunasan pesanan acara.
                @endif
            </p>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode atau nama pemesan..."
                   class="w-full sm:w-64 rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:bg-white focus:border-[#5D3A1A] focus:outline-none">
            <select name="status" class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                <option value="">Semua Status Acara</option>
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
                        <th class="py-3">Kode &amp; Pemesan</th>
                        <th class="py-3">Acara</th>
                        <th class="py-3 text-right">Nilai Kontrak</th>
                        <th class="py-3 text-right">Dana Masuk Neto</th>
                        <th class="py-3 text-right">Sisa Piutang</th>
                        <th class="py-3">Jatuh Tempo</th>
                        <th class="py-3">Status Piutang</th>
                        <th class="py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($reservations as $r)
                        @php
                            $netPaid = $r->netPaid();
                            $remaining = $r->remainingBalance();
                            $recStatus = $r->receivableStatus();
                        @endphp
                        <tr class="hover:bg-slate-50/70" x-data="{ detailModal: false, payModal: false, refundModal: false }">
                            <td class="py-3.5">
                                <div class="font-mono text-slate-500 text-[11px]">{{ $r->reservation_code }}</div>
                                <div class="font-semibold text-slate-800">{{ $r->customer_name }}</div>
                            </td>
                            <td class="py-3.5 text-slate-600">
                                <div>{{ $r->event_category }}</div>
                                <div class="text-[11px] text-slate-400">{{ $r->event_date->format('d/m/Y') }} ({{ $r->statusLabel() }})</div>
                            </td>
                            <td class="py-3.5 text-right font-semibold tabular-nums">Rp {{ number_format($r->total_contract_value, 0, ',', '.') }}</td>
                            <td class="py-3.5 text-right font-semibold text-emerald-700 tabular-nums">Rp {{ number_format($netPaid, 0, ',', '.') }}</td>
                            <td class="py-3.5 text-right font-bold tabular-nums {{ $remaining > 0 ? 'text-amber-700' : 'text-slate-500' }}">Rp {{ number_format($remaining, 0, ',', '.') }}</td>
                            <td class="py-3.5 tabular-nums text-slate-500">{{ $r->payment_due_date?->format('d/m/Y') ?? '-' }}</td>
                            <td class="py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold
                                    {{ $recStatus === 'Lunas' ? 'bg-emerald-50 text-emerald-700' : ($recStatus === 'Mendekati Jatuh Tempo' || $recStatus === 'Menunggu Refund' ? 'bg-rose-50 text-rose-700' : ($recStatus === 'Direfund' ? 'bg-slate-100 text-slate-600' : 'bg-amber-50 text-amber-700')) }}">
                                    {{ $recStatus }}
                                </span>
                            </td>
                            <td class="py-3.5 text-right space-x-1 whitespace-nowrap">
                                <button @click="detailModal = true" type="button" class="inline-flex items-center rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 px-2.5 py-1 font-semibold">Riwayat ({{ $r->payments->count() }})</button>

                                @if ($canMutate)
                                    @if ($r->status !== 'cancelled' && $remaining > 0)
                                        <button @click="payModal = true" type="button" class="inline-flex items-center rounded-lg bg-[#5D3A1A] hover:bg-[#442911] text-white px-2.5 py-1 font-semibold">+ Bayar</button>
                                    @endif
                                    @if ($r->status === 'cancelled' && $netPaid > 0)
                                        <button @click="refundModal = true" type="button" class="inline-flex items-center rounded-lg bg-rose-600 hover:bg-rose-700 text-white px-2.5 py-1 font-semibold">Refund</button>
                                    @endif
                                @endif

                                {{-- Modal Riwayat Pembayaran --}}
                                <div x-show="detailModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 text-left">
                                    <div @click.outside="detailModal = false" class="w-full max-w-lg rounded-2xl bg-white border border-slate-200 p-6 shadow-xl">
                                        <div class="flex items-center justify-between mb-4">
                                            <h3 class="text-base font-bold text-slate-900">Riwayat Pembayaran — {{ $r->reservation_code }}</h3>
                                            <button @click="detailModal = false" class="text-slate-400 hover:text-slate-700 text-lg">&times;</button>
                                        </div>
                                        <div class="divide-y divide-slate-100 max-h-72 overflow-y-auto text-xs">
                                            @forelse ($r->payments as $pay)
                                                <div class="py-2.5 flex items-center justify-between gap-3">
                                                    <div>
                                                        <div class="font-semibold text-slate-800">{{ $pay->typeLabel() }} ({{ $pay->paymentMethod?->name ?? 'Manual' }})</div>
                                                        <div class="text-[11px] text-slate-400">{{ $pay->payment_date->format('d/m/Y') }} &bull; {{ $pay->notes ?? '-' }}</div>
                                                    </div>
                                                    <div class="font-bold tabular-nums {{ $pay->payment_type === 'refund' ? 'text-rose-600' : 'text-emerald-700' }}">
                                                        {{ $pay->payment_type === 'refund' ? '-' : '+' }}Rp {{ number_format($pay->amount, 0, ',', '.') }}
                                                    </div>
                                                </div>
                                            @empty
                                                <div class="py-6 text-center text-slate-400">Belum ada riwayat pembayaran.</div>
                                            @endforelse
                                        </div>
                                    </div>
                                </div>

                                @if ($canMutate)
                                    {{-- Modal Input DP / Pelunasan --}}
                                    <div x-show="payModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 text-left">
                                        <div @click.outside="payModal = false" class="w-full max-w-md rounded-2xl bg-white border border-slate-200 p-6 shadow-xl">
                                            <h3 class="text-base font-bold text-slate-900">Catat DP / Pelunasan</h3>
                                            <p class="text-xs text-slate-500 mt-0.5">Sisa tagihan: <strong>Rp {{ number_format($remaining, 0, ',', '.') }}</strong></p>

                                            <form method="POST" action="{{ route('reservasi.payments.store', $r) }}" enctype="multipart/form-data" class="mt-4 space-y-3">
                                                @csrf
                                                <div class="grid grid-cols-2 gap-3">
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Termin</label>
                                                        <select name="payment_type" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                                                            <option value="dp">Uang Muka (DP)</option>
                                                            <option value="settlement">Pelunasan / Termin</option>
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Metode Bayar</label>
                                                        <select name="payment_method_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                                                            @foreach ($paymentMethods as $pm)
                                                                <option value="{{ $pm->id }}">{{ $pm->name }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="grid grid-cols-2 gap-3">
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nominal (Rp)</label>
                                                        <input type="number" name="amount" max="{{ $remaining }}" min="1" value="{{ (int) $remaining }}" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Bayar</label>
                                                        <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Bukti Transfer (Opsional)</label>
                                                    <input type="file" name="proof_file" accept=".jpg,.jpeg,.png,.pdf" class="w-full text-xs text-slate-500">
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan</label>
                                                    <input type="text" name="notes" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                                                </div>
                                                <div class="flex justify-end gap-2 pt-2">
                                                    <button @click="payModal = false" type="button" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600">Batal</button>
                                                    <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-4 py-2 text-xs font-semibold">Simpan</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>

                                    {{-- Modal Refund Pembatalan --}}
                                    <div x-show="refundModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 text-left">
                                        <div @click.outside="refundModal = false" class="w-full max-w-md rounded-2xl bg-white border border-slate-200 p-6 shadow-xl">
                                            <h3 class="text-base font-bold text-rose-700">Proses Refund Pembatalan</h3>
                                            <p class="text-xs text-slate-500 mt-0.5">Dana masuk tersedia untuk direfund: <strong>Rp {{ number_format($netPaid, 0, ',', '.') }}</strong></p>

                                            <form method="POST" action="{{ route('reservasi.refund.store', $r) }}" enctype="multipart/form-data" class="mt-4 space-y-3">
                                                @csrf
                                                <div class="grid grid-cols-2 gap-3">
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nominal Refund (Rp)</label>
                                                        <input type="number" name="amount" max="{{ $netPaid }}" min="1" value="{{ (int) $netPaid }}" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Refund</label>
                                                        <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Metode Pengembalian</label>
                                                    <select name="payment_method_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                                                        @foreach ($paymentMethods as $pm)
                                                            <option value="{{ $pm->id }}">{{ $pm->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Bukti Transfer Refund (Opsional)</label>
                                                    <input type="file" name="proof_file" accept=".jpg,.jpeg,.png,.pdf" class="w-full text-xs text-slate-500">
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Alasan Refund</label>
                                                    <input type="text" name="notes" placeholder="Misal: Pembatalan H-7 sesuai kesepakatan" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                                                </div>
                                                <div class="flex justify-end gap-2 pt-2">
                                                    <button @click="refundModal = false" type="button" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600">Batal</button>
                                                    <button type="submit" data-loading-text="Memproses..." class="rounded-xl bg-rose-600 hover:bg-rose-700 text-white px-4 py-2 text-xs font-semibold">Konfirmasi Refund</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-8 text-center text-slate-400">Belum ada data reservasi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $reservations->links() }}</div>
    </div>
</div>
@endsection
