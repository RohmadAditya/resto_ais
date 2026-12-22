@extends('layouts.app')

@section('title', 'Barang Datang (Pembelian)')
@section('breadcrumb', 'Pembelian / Barang Datang')

@section('content')
@php
    $hasError = $errors->any() && in_array(old('_modal_mode'), ['create', 'edit'], true);
    $defaultSupplierId = $activeSuppliers->first()?->id ?? $suppliers->first()?->id ?? '';
    $oldItems = old('items');
    $normalizedOldItems = [];
    if (is_array($oldItems) && count($oldItems) > 0) {
        $i = 1;
        foreach ($oldItems as $row) {
            $normalizedOldItems[] = [
                '_key' => $i++,
                'item_name' => $row['item_name'] ?? '',
                'quantity' => $row['quantity'] ?? '',
                'unit' => $row['unit'] ?? 'kg',
                'total_cost' => isset($row['total_cost']) ? (float) $row['total_cost'] : 0,
            ];
        }
    }
@endphp
<div
    class="space-y-5"
    x-data="{
        open: false,
        mode: 'create',
        title: 'Catat Barang Datang (Lunas)',
        action: @js(route('purchases.store')),
        deleteAction: '',
        nextKey: 1,
        items: [],
        form: {
            supplier_id: @js((string) $defaultSupplierId),
            purchase_date: @js(date('Y-m-d')),
            notes: '',
        },
        makeEmptyItem() {
            return {
                _key: this.nextKey++,
                item_name: '',
                quantity: '',
                unit: 'kg',
                total_cost: 0,
            };
        },
        addItem() {
            this.items.push(this.makeEmptyItem());
        },
        removeItem(key) {
            if (this.items.length <= 1) return;
            this.items = this.items.filter(item => item._key !== key);
        },
        get grandTotal() {
            return this.items.reduce((sum, item) => sum + (Number(item.total_cost) || 0), 0);
        },
        formatRupiah(value) {
            return new Intl.NumberFormat('id-ID').format(Math.round(Number(value) || 0));
        },
        openCreate() {
            this.mode = 'create';
            this.title = 'Catat Barang Datang (Lunas)';
            this.action = @js(route('purchases.store'));
            this.deleteAction = '';
            this.nextKey = 1;
            this.items = [this.makeEmptyItem()];
            this.form = {
                supplier_id: @js((string) $defaultSupplierId),
                purchase_date: @js(date('Y-m-d')),
                notes: '',
            };
            this.open = true;
            this.$nextTick(() => {
                window.resetModalFormState(this.$refs.modalForm);
                window.setSelect2Value(this.$refs.supplierSelect, this.form.supplier_id);
            });
        },
        openEdit(payload) {
            this.mode = 'edit';
            this.title = payload.title || 'Edit Nota Pembelian';
            this.action = payload.action;
            this.deleteAction = payload.deleteAction || '';
            this.nextKey = 1;
            const loaded = Array.isArray(payload.data.items) && payload.data.items.length > 0
                ? payload.data.items.map(item => ({
                    _key: this.nextKey++,
                    item_name: item.item_name ?? '',
                    quantity: item.quantity ?? '',
                    unit: item.unit ?? 'kg',
                    total_cost: Number(item.total_cost) || 0,
                }))
                : [this.makeEmptyItem()];
            this.items = loaded;
            this.form = {
                supplier_id: String(payload.data.supplier_id ?? ''),
                purchase_date: payload.data.purchase_date ?? '',
                notes: payload.data.notes ?? '',
            };
            this.open = true;
            this.$nextTick(() => {
                window.resetModalFormState(this.$refs.modalForm);
                window.setSelect2Value(this.$refs.supplierSelect, this.form.supplier_id);
            });
        },
        init() {
            @if ($hasError)
                this.mode = @js(old('_modal_mode', 'create'));
                this.title = @js(old('_modal_title', old('_modal_mode') === 'edit' ? 'Edit Nota Pembelian' : 'Catat Barang Datang (Lunas)'));
                this.action = @js(old('_modal_action', route('purchases.store')));
                this.deleteAction = @js(old('_modal_delete_action', ''));
                this.form = {
                    supplier_id: @js((string) old('supplier_id', $defaultSupplierId)),
                    purchase_date: @js(old('purchase_date', date('Y-m-d'))),
                    notes: @js(old('notes', '')),
                };
                const restored = @js($normalizedOldItems);
                this.nextKey = restored.length + 1;
                this.items = restored.length > 0 ? restored : [this.makeEmptyItem()];
                this.open = true;
                this.$nextTick(() => {
                    window.setSelect2Value(this.$refs.supplierSelect, this.form.supplier_id);
                });
            @elseif ($initialEdit)
                this.openEdit(@js($initialEdit));
            @elseif (request()->boolean('create'))
                this.openCreate();
            @endif
        }
    }"
    @open-purchase-edit.window="openEdit($event.detail)"
>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Barang Datang (Pembelian)</h1>
            <p class="text-sm text-slate-500 mt-0.5">Pencatatan nota penerimaan barang dari supplier berstatus Lunas.</p>
        </div>
        <button type="button" @click="openCreate()" class="inline-flex items-center justify-center rounded-full bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-xs font-semibold transition-colors cursor-pointer">
            + Catat Barang Datang
        </button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <div class="flex flex-wrap items-center gap-3">
            <select id="filter-supplier" class="dt-filter rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                <option value="">Semua Supplier</option>
                @foreach ($suppliers as $sup)
                    <option value="{{ $sup->id }}">{{ $sup->nama_supplier }}</option>
                @endforeach
            </select>
            <button type="button" id="filter-reset" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Reset</button>
        </div>

        <table id="purchases-table" class="w-full text-left text-xs">
            <thead>
                <tr>
                    <th>Kode Nota</th>
                    <th>Tanggal</th>
                    <th>Supplier</th>
                    <th>Daftar Barang</th>
                    <th class="text-right">Total Nota</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    <x-form-modal show="open" title-expr="title" max-width="3xl">
        <form x-ref="modalForm" method="POST" :action="action" class="space-y-4">
            @csrf
            <template x-if="mode === 'edit'">
                <input type="hidden" name="_method" value="PUT">
            </template>
            <input type="hidden" name="_modal_mode" :value="mode">
            <input type="hidden" name="_modal_title" :value="title">
            <input type="hidden" name="_modal_action" :value="action">
            <input type="hidden" name="_modal_delete_action" :value="deleteAction">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Supplier <span class="text-rose-500">*</span></label>
                    <select name="supplier_id" x-ref="supplierSelect" x-model="form.supplier_id" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                        @foreach ($suppliers as $sup)
                            <option value="{{ $sup->id }}">{{ $sup->nama_supplier }}{{ !$sup->status_aktif ? ' (Nonaktif)' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Penerimaan <span class="text-rose-500">*</span></label>
                    <input type="date" name="purchase_date" x-model="form.purchase_date" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </div>

            {{-- Form Dinamis Multi-Barang (Create & Edit) --}}
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <label class="block text-xs font-semibold text-slate-700">Daftar Barang Datang <span class="text-rose-500">*</span></label>
                    <span class="text-[11px] text-slate-400" x-text="items.length + ' barang'"></span>
                </div>

                <div class="rounded-xl border border-slate-200 overflow-hidden bg-white">
                    {{-- Table Header (Desktop) --}}
                    <div class="hidden sm:grid sm:grid-cols-[24px_1fr_92px_88px_140px_32px] gap-2.5 items-center bg-slate-50 border-b border-slate-200 px-3 py-2 text-[11px] font-semibold text-slate-500">
                        <div class="text-center">#</div>
                        <div>Nama Bahan / Barang</div>
                        <div class="text-right">Qty</div>
                        <div>Satuan</div>
                        <div class="text-right">Biaya (Rp)</div>
                        <div></div>
                    </div>

                    {{-- Dynamic Rows --}}
                    <div class="divide-y divide-slate-100">
                        <template x-for="(item, idx) in items" :key="item._key">
                            <div class="grid grid-cols-1 sm:grid-cols-[24px_1fr_92px_88px_140px_32px] gap-2.5 items-center px-3 py-2.5">
                                {{-- Row Number (Desktop) --}}
                                <div class="hidden sm:flex items-center justify-center text-[11px] font-semibold text-slate-400 tabular-nums" x-text="idx + 1"></div>

                                {{-- Mobile Header --}}
                                <div class="flex sm:hidden items-center justify-between pb-1 border-b border-slate-100">
                                    <span class="text-[11px] font-semibold text-slate-500" x-text="'Barang #' + (idx + 1)"></span>
                                    <button
                                        type="button"
                                        @click="removeItem(item._key)"
                                        :disabled="items.length <= 1"
                                        :class="items.length <= 1 ? 'text-slate-300 cursor-not-allowed' : 'text-rose-500 hover:text-rose-700 cursor-pointer'"
                                        class="text-[11px] font-semibold"
                                    >Hapus</button>
                                </div>

                                {{-- Nama Bahan / Barang --}}
                                <div>
                                    <label class="block sm:hidden text-[11px] font-semibold text-slate-600 mb-1">Nama Bahan / Barang</label>
                                    <input
                                        type="text"
                                        :name="`items[${item._key}][item_name]`"
                                        x-model="item.item_name"
                                        placeholder="Misal: Daging Sapi Segar"
                                        required
                                        class="w-full h-9 rounded-lg border border-slate-200 bg-white px-2.5 text-xs text-slate-800 placeholder:text-slate-400 focus:border-[#5D3A1A] focus:outline-none"
                                    >
                                </div>

                                {{-- Mobile 3-column row for Qty / Satuan / Biaya --}}
                                <div class="grid grid-cols-12 gap-2 sm:contents">
                                    <div class="col-span-4 sm:col-span-1">
                                        <label class="block sm:hidden text-[11px] font-semibold text-slate-600 mb-1">Qty</label>
                                        <input
                                            type="text"
                                            inputmode="decimal"
                                            data-autonumeric="decimal"
                                            data-min="0.01"
                                            :name="`items[${item._key}][quantity]`"
                                            x-init="$nextTick(() => window.setAutoNumericValue($el, item.quantity, { min: 0.01 }))"
                                            @an-change="item.quantity = $event.detail.value || ''"
                                            placeholder="0,00"
                                            required
                                            class="w-full h-9 rounded-lg border border-slate-200 bg-white px-2.5 text-xs text-right text-slate-800 tabular-nums placeholder:text-slate-400 focus:border-[#5D3A1A] focus:outline-none"
                                        >
                                    </div>
                                    <div class="col-span-3 sm:col-span-1">
                                        <label class="block sm:hidden text-[11px] font-semibold text-slate-600 mb-1">Satuan</label>
                                        <input
                                            type="text"
                                            :name="`items[${item._key}][unit]`"
                                            x-model="item.unit"
                                            placeholder="kg"
                                            required
                                            class="w-full h-9 rounded-lg border border-slate-200 bg-white px-2.5 text-xs text-slate-800 placeholder:text-slate-400 focus:border-[#5D3A1A] focus:outline-none"
                                        >
                                    </div>
                                    <div class="col-span-5 sm:col-span-1">
                                        <label class="block sm:hidden text-[11px] font-semibold text-slate-600 mb-1">Biaya (Rp)</label>
                                        <input
                                            type="text"
                                            inputmode="numeric"
                                            data-autonumeric="currency"
                                            data-min="0"
                                            :name="`items[${item._key}][total_cost]`"
                                            x-init="$nextTick(() => window.setAutoNumericValue($el, item.total_cost, { min: 0 }))"
                                            @an-change="item.total_cost = $event.detail.value || 0"
                                            required
                                            class="w-full h-9 rounded-lg border border-slate-200 bg-white px-2.5 text-xs text-right font-medium text-slate-800 tabular-nums focus:border-[#5D3A1A] focus:outline-none"
                                        >
                                    </div>
                                </div>

                                {{-- Delete Button (Desktop) --}}
                                <div class="hidden sm:flex items-center justify-center">
                                    <button
                                        type="button"
                                        @click="removeItem(item._key)"
                                        :disabled="items.length <= 1"
                                        :class="items.length <= 1 ? 'text-slate-300 cursor-not-allowed' : 'text-slate-400 hover:text-rose-600 hover:bg-rose-50 cursor-pointer'"
                                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg transition-colors"
                                        title="Hapus baris"
                                        aria-label="Hapus baris"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- Footer: Add Row + Grand Total --}}
                    <div class="flex flex-wrap items-center justify-between gap-3 bg-slate-50/80 border-t border-slate-200 px-3 py-2.5">
                        <button
                            type="button"
                            @click="addItem()"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-[#5D3A1A]/25 bg-white hover:bg-amber-50 text-[#5D3A1A] px-3 py-1.5 text-xs font-semibold transition-colors cursor-pointer"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>Tambah Barang</span>
                        </button>
                        <div class="flex items-baseline gap-2 pr-1">
                            <span class="text-xs font-medium text-slate-500">Total Nota</span>
                            <span class="text-sm font-bold text-[#5D3A1A] tabular-nums" x-text="'Rp ' + formatRupiah(grandTotal)"></span>
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Penerimaan</label>
                <textarea name="notes" rows="2" x-model="form.notes" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none"></textarea>
            </div>

            <div class="pt-4 flex items-center justify-end gap-2.5">
                <button type="button" @click="open = false" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-sm font-semibold transition-colors cursor-pointer" x-text="mode === 'edit' ? 'Simpan Perubahan' : 'Simpan Nota (Lunas)'"></button>
            </div>
        </form>

        <div x-show="mode === 'edit'">
            <x-delete-modal action-expr="deleteAction" title="Hapus Nota Pembelian" />
        </div>
    </x-form-modal>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const table = window.initServerDataTable('#purchases-table', {
        ajaxUrl: @json(route('purchases.index')),
        order: [[1, 'desc']],
        extraData: (d) => {
            d.supplier_id = document.getElementById('filter-supplier').value;
        },
        columns: [
            { data: 'purchase_code', name: 'purchase_code' },
            { data: 'purchase_date', name: 'purchase_date' },
            { data: 'supplier_name', name: 'supplier_name', orderable: false },
            { data: 'items_summary', name: 'items_summary', orderable: false },
            { data: 'total_cost', name: 'total_cost', className: 'text-right' },
            { data: 'status', name: 'status', searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-right' },
        ],
    });
    window.bindDataTableFilters(table, '.dt-filter', '#filter-reset');

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-open-edit]');
        if (!btn) return;
        window.dispatchEvent(new CustomEvent('open-purchase-edit', { detail: JSON.parse(btn.dataset.openEdit) }));
    });
});
</script>
@endpush
