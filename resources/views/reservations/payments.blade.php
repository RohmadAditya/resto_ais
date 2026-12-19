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
        <div class="flex flex-wrap items-center gap-3">
            <select id="filter-status" class="dt-filter rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                <option value="">Semua Status Acara</option>
                @foreach (\App\Models\Reservation::STATUSES as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            <button type="button" id="filter-reset" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Reset</button>
        </div>

        <table id="reservation-payments-table" class="w-full text-left text-xs">
            <thead>
                <tr>
                    <th>Kode &amp; Pemesan</th>
                    <th>Acara</th>
                    <th class="text-right">Nilai Kontrak</th>
                    <th class="text-right">Dana Masuk Neto</th>
                    <th class="text-right">Sisa Piutang</th>
                    <th>Jatuh Tempo</th>
                    <th>Status Piutang</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

{{-- Reusable Modal Riwayat Pembayaran --}}
<div
    x-data="{ open: false, code: '', payments: [] }"
    @open-rsv-history.window="code = $event.detail.code; payments = $event.detail.payments; open = true"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 text-left"
>
    <div @click.outside="open = false" class="w-full max-w-lg rounded-2xl bg-white border border-slate-200 p-6 shadow-xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-900">Riwayat Pembayaran — <span x-text="code"></span></h3>
            <button @click="open = false" type="button" class="text-slate-400 hover:text-slate-700 text-lg">&times;</button>
        </div>
        <div class="divide-y divide-slate-100 max-h-72 overflow-y-auto text-xs">
            <template x-if="payments.length === 0">
                <div class="py-6 text-center text-slate-400">Belum ada riwayat pembayaran.</div>
            </template>
            <template x-for="(pay, idx) in payments" :key="idx">
                <div class="py-2.5 flex items-center justify-between gap-3">
                    <div>
                        <div class="font-semibold text-slate-800" x-text="pay.type_label + ' (' + pay.method + ')'"></div>
                        <div class="text-[11px] text-slate-400" x-text="pay.date + ' • ' + pay.notes"></div>
                    </div>
                    <div class="font-bold tabular-nums" :class="pay.is_refund ? 'text-rose-600' : 'text-emerald-700'" x-text="(pay.is_refund ? '-' : '+') + 'Rp ' + pay.amount_fmt"></div>
                </div>
            </template>
        </div>
    </div>
</div>

@if ($canMutate)
    {{-- Reusable Modal Input DP / Pelunasan --}}
    <div
        x-data="{ open: false, url: '', remaining: 0, remainingFmt: '0' }"
        @open-rsv-pay.window="url = $event.detail.url; remaining = $event.detail.remaining; remainingFmt = $event.detail.remaining_fmt; open = true; $nextTick(() => window.setAutoNumericValue($refs.payAmount, remaining, { min: 1, max: remaining }))"
        x-show="open"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 text-left"
    >
        <div @click.outside="open = false" class="w-full max-w-md rounded-2xl bg-white border border-slate-200 p-6 shadow-xl">
            <h3 class="text-base font-bold text-slate-900">Catat DP / Pelunasan</h3>
            <p class="text-xs text-slate-500 mt-0.5">Sisa tagihan: <strong x-text="'Rp ' + remainingFmt"></strong></p>

            <form method="POST" :action="url" enctype="multipart/form-data" class="mt-4 space-y-3">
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
                        <input type="text" inputmode="numeric" x-ref="payAmount" data-autonumeric="currency" data-min="1" name="amount" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs tabular-nums">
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
                    <button @click="open = false" type="button" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600">Batal</button>
                    <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-4 py-2 text-xs font-semibold">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Reusable Modal Refund Pembatalan --}}
    <div
        x-data="{ open: false, url: '', netPaid: 0, netPaidFmt: '0' }"
        @open-rsv-refund.window="url = $event.detail.url; netPaid = $event.detail.net_paid; netPaidFmt = $event.detail.net_paid_fmt; open = true; $nextTick(() => window.setAutoNumericValue($refs.refundAmount, netPaid, { min: 1, max: netPaid }))"
        x-show="open"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 text-left"
    >
        <div @click.outside="open = false" class="w-full max-w-md rounded-2xl bg-white border border-slate-200 p-6 shadow-xl">
            <h3 class="text-base font-bold text-rose-700">Proses Refund Pembatalan</h3>
            <p class="text-xs text-slate-500 mt-0.5">Dana masuk tersedia untuk direfund: <strong x-text="'Rp ' + netPaidFmt"></strong></p>

            <form method="POST" :action="url" enctype="multipart/form-data" class="mt-4 space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nominal Refund (Rp)</label>
                        <input type="text" inputmode="numeric" x-ref="refundAmount" data-autonumeric="currency" data-min="1" name="amount" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs tabular-nums">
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
                    <button @click="open = false" type="button" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600">Batal</button>
                    <button type="submit" data-loading-text="Memproses..." class="rounded-xl bg-rose-600 hover:bg-rose-700 text-white px-4 py-2 text-xs font-semibold">Konfirmasi Refund</button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const table = window.initServerDataTable('#reservation-payments-table', {
        ajaxUrl: @json(route('reservasi.payments')),
        order: [[1, 'asc']],
        extraData: (d) => {
            d.status = document.getElementById('filter-status').value;
        },
        columns: [
            { data: 'customer_name', name: 'customer_name' },
            { data: 'event_date', name: 'event_date' },
            { data: 'total_contract_value', name: 'total_contract_value', className: 'text-right' },
            { data: 'net_paid', name: 'net_paid', orderable: false, searchable: false, className: 'text-right' },
            { data: 'remaining_balance', name: 'remaining_balance', orderable: false, searchable: false, className: 'text-right' },
            { data: 'payment_due_date', name: 'payment_due_date' },
            { data: 'receivable_status', name: 'receivable_status', orderable: false, searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-right' },
        ],
    });
    window.bindDataTableFilters(table, '.dt-filter', '#filter-reset');

    document.addEventListener('click', (e) => {
        const histBtn = e.target.closest('[data-open-history]');
        if (histBtn) {
            window.dispatchEvent(new CustomEvent('open-rsv-history', { detail: JSON.parse(histBtn.dataset.openHistory) }));
            return;
        }
        const payBtn = e.target.closest('[data-open-pay]');
        if (payBtn) {
            window.dispatchEvent(new CustomEvent('open-rsv-pay', { detail: JSON.parse(payBtn.dataset.openPay) }));
            return;
        }
        const refBtn = e.target.closest('[data-open-refund]');
        if (refBtn) {
            window.dispatchEvent(new CustomEvent('open-rsv-refund', { detail: JSON.parse(refBtn.dataset.openRefund) }));
        }
    });
});
</script>
@endpush
