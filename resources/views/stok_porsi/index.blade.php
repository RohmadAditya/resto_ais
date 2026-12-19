@extends('layouts.app')

@section('title', 'Stok Porsi Menu')
@section('breadcrumb', 'Stok & Pembelian / Stok Porsi Menu')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Stok Porsi Menu</h1>
            <p class="text-sm text-slate-500 mt-0.5">Manajemen porsi hidangan prasmanan matang (khusus Porsi Tunggal; Paket Menu tidak memotong stok).</p>
        </div>
        <a href="{{ route('waste.index', ['create' => 1]) }}" class="inline-flex items-center justify-center rounded-full border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 px-5 py-2.5 text-xs font-semibold transition-colors">
            Catat Makanan Basi / Waste
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <div class="flex flex-wrap items-center gap-3">
            <select id="filter-category" class="dt-filter rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </select>
            <label class="inline-flex items-center gap-1.5 text-xs text-slate-600 cursor-pointer">
                <input type="checkbox" id="filter-low-only" value="1" class="dt-filter rounded border-slate-300 text-[#5D3A1A]">
                <span>Hanya Stok Menipis / Habis</span>
            </label>
            <button type="button" id="filter-reset" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Reset</button>
        </div>

        <table id="portion-stock-table" class="w-full text-left text-xs">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Menu</th>
                    <th>Kategori</th>
                    <th class="text-right">Stok Saat Ini</th>
                    <th class="text-right">Batas Min</th>
                    <th>Status</th>
                    <th class="text-right">Restock / Koreksi</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    {{-- Reusable Modal Restock / Adjustment --}}
    <div
        x-data="{ open: false, actionType: 'restock', name: '', stock: 0, url: '' }"
        @open-stock-modal.window="actionType = $event.detail.actionType; name = $event.detail.name; stock = $event.detail.stock; url = $event.detail.url; open = true; $nextTick(() => window.setAutoNumericValue($refs.qtyInput, actionType === 'restock' ? '' : stock, { min: 0 }))"
        x-show="open"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 text-left"
    >
        <div @click.outside="open = false" class="w-full max-w-md rounded-2xl bg-white border border-slate-200 p-6 shadow-xl">
            <h3 class="text-base font-bold text-slate-900" x-text="actionType === 'restock' ? 'Tambah Stok (Restock): ' + name : 'Koreksi Fisik Stok: ' + name"></h3>
            <p class="text-xs text-slate-500 mt-1">Stok saat ini: <strong x-text="stock + ' porsi'"></strong></p>

            <form method="POST" :action="url" class="mt-4 space-y-3">
                @csrf
                <input type="hidden" name="action_type" :value="actionType">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1" x-text="actionType === 'restock' ? 'Jumlah Porsi Ditambahkan' : 'Jumlah Stok Fisik Baru'"></label>
                    <input type="text" inputmode="numeric" x-ref="qtyInput" data-autonumeric="integer" data-min="0" name="quantity" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan</label>
                    <input type="text" name="notes" placeholder="Misal: Masak kloter siang" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button @click="open = false" type="button" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600">Batal</button>
                    <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-4 py-2 text-xs font-semibold">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Log Mutasi Stok Terbaru --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Log Pergerakan Stok Terakhir</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-100 text-slate-400 font-semibold">
                        <th class="py-2">Waktu</th>
                        <th class="py-2">Menu</th>
                        <th class="py-2">Tipe</th>
                        <th class="py-2 text-right">Perubahan</th>
                        <th class="py-2 text-right">Saldo Akhir</th>
                        <th class="py-2">Oleh</th>
                        <th class="py-2">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($recentMovements as $mv)
                        <tr>
                            <td class="py-2.5 text-slate-500 tabular-nums">{{ $mv->created_at->format('d/m H:i') }}</td>
                            <td class="py-2.5 font-semibold text-slate-800">{{ $mv->menuItem?->name ?? '-' }}</td>
                            <td class="py-2.5 uppercase text-[10px] font-semibold text-slate-500">{{ $mv->type }}</td>
                            <td class="py-2.5 text-right font-bold tabular-nums {{ $mv->quantity_change >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $mv->quantity_change >= 0 ? '+' . $mv->quantity_change : $mv->quantity_change }}
                            </td>
                            <td class="py-2.5 text-right tabular-nums">{{ $mv->stock_after }}</td>
                            <td class="py-2.5 text-slate-600">{{ $mv->creator?->name ?? '-' }}</td>
                            <td class="py-2.5 text-slate-500">{{ $mv->notes ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-6 text-center text-slate-400">Belum ada log pergerakan stok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const table = window.initServerDataTable('#portion-stock-table', {
        ajaxUrl: @json(route('stok-porsi.index')),
        order: [[3, 'asc'], [1, 'asc']],
        extraData: (d) => {
            d.category_id = document.getElementById('filter-category').value;
            d.low_only = document.getElementById('filter-low-only').checked ? 1 : '';
        },
        columns: [
            { data: 'code', name: 'code' },
            { data: 'name', name: 'name' },
            { data: 'category_name', name: 'category_name', orderable: false },
            { data: 'stock_qty', name: 'stock_qty', className: 'text-right' },
            { data: 'low_stock_threshold', name: 'low_stock_threshold', className: 'text-right' },
            { data: 'stock_status', name: 'stock_status', orderable: false, searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-right' },
        ],
    });
    window.bindDataTableFilters(table, '.dt-filter', '#filter-reset');

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-open-stock]');
        if (!btn) return;
        const detail = JSON.parse(btn.dataset.openStock);
        window.dispatchEvent(new CustomEvent('open-stock-modal', { detail }));
    });
});
</script>
@endpush
