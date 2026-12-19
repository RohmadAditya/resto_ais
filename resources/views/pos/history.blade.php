@extends('layouts.app')

@section('title', 'Riwayat Transaksi & Void')
@section('breadcrumb', 'Kasir & Penjualan / Riwayat Transaksi & Void')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Riwayat Transaksi &amp; Void</h1>
            <p class="text-sm text-slate-500 mt-0.5">Omzet POS Bersih Hari Ini: <strong class="text-[#5D3A1A] tabular-nums">Rp {{ number_format($todayNetOmzet, 0, ',', '.') }}</strong></p>
        </div>
        <a href="{{ route('pos.index') }}" class="inline-flex items-center justify-center rounded-full bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-xs font-semibold transition-colors">
            + Transaksi Baru
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <div class="flex flex-wrap items-center gap-3">
            <input type="date" id="filter-date" class="dt-filter rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
            <select id="filter-status" class="dt-filter rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                <option value="">Semua Status</option>
                <option value="completed">Selesai</option>
                <option value="void">Void</option>
            </select>
            <button type="button" id="filter-reset" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Reset</button>
        </div>

        <table id="pos-history-table" class="w-full text-left text-xs">
            <thead>
                <tr>
                    <th>Kode Transaksi</th>
                    <th>Waktu</th>
                    <th>Kasir</th>
                    <th>Metode</th>
                    <th class="text-right">Grand Total</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

{{-- Reusable Void Modal --}}
<div
    x-data="{ open: false, code: '', url: '' }"
    @open-void-modal.window="code = $event.detail.code; url = $event.detail.url; open = true"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 text-left"
>
    <div @click.outside="open = false" class="w-full max-w-md rounded-2xl bg-white border border-slate-200 p-6 shadow-xl">
        <h3 class="text-base font-bold text-slate-900">Void Transaksi <span x-text="code"></span></h3>
        <p class="text-xs text-slate-500 mt-1">Pembatalan transaksi akan memotong omzet harian dan mengembalikan stok porsi secara otomatis.</p>
        <form method="POST" :action="url" class="mt-4 space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Alasan Void <span class="text-rose-500">*</span></label>
                <input type="text" name="void_reason" required minlength="3" placeholder="Misal: Salah input menu" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button @click="open = false" type="button" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600">Batal</button>
                <button type="submit" data-loading-text="Memproses..." class="rounded-xl bg-rose-600 hover:bg-rose-700 text-white px-4 py-2 text-xs font-semibold">Konfirmasi Void</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const table = window.initServerDataTable('#pos-history-table', {
        ajaxUrl: @json(route('pos.history')),
        order: [[1, 'desc']],
        pageLength: 10,
        extraData: (d) => {
            d.date = document.getElementById('filter-date').value;
            d.status = document.getElementById('filter-status').value;
        },
        columns: [
            { data: 'transaction_code', name: 'transaction_code' },
            { data: 'created_at', name: 'created_at' },
            { data: 'cashier_name', name: 'cashier_name', orderable: false },
            { data: 'payment_method_name_snapshot', name: 'payment_method_name_snapshot' },
            { data: 'grand_total', name: 'grand_total', className: 'text-right' },
            { data: 'status', name: 'status' },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-right' },
        ],
    });
    window.bindDataTableFilters(table, '.dt-filter', '#filter-reset');

    document.addEventListener('click', (e) => {
        const receiptBtn = e.target.closest('[data-open-receipt]');
        if (receiptBtn) {
            window.dispatchEvent(new CustomEvent('open-receipt-modal', { detail: JSON.parse(receiptBtn.dataset.openReceipt) }));
            return;
        }
        const btn = e.target.closest('[data-open-void]');
        if (!btn) return;
        const detail = JSON.parse(btn.dataset.openVoid);
        window.dispatchEvent(new CustomEvent('open-void-modal', { detail }));
    });
});
</script>
@endpush
