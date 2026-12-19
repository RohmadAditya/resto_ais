@extends('layouts.app')

@section('title', 'Barang Datang (Pembelian)')
@section('breadcrumb', 'Stok & Pembelian / Barang Datang')

@section('content')
@php
    $hasError = $errors->any() && in_array(old('_modal_mode'), ['create', 'edit'], true);
    $defaultSupplierId = $activeSuppliers->first()?->id ?? $suppliers->first()?->id ?? '';
@endphp
<div
    class="space-y-5"
    x-data="{
        open: false,
        mode: 'create',
        title: 'Catat Barang Datang (Lunas)',
        action: @js(route('purchases.store')),
        deleteAction: '',
        form: {
            supplier_id: @js((string) $defaultSupplierId),
            purchase_date: @js(date('Y-m-d')),
            item_name: '',
            quantity: '',
            unit: 'kg',
            total_cost: 0,
            notes: '',
        },
        openCreate() {
            this.mode = 'create';
            this.title = 'Catat Barang Datang (Lunas)';
            this.action = @js(route('purchases.store'));
            this.deleteAction = '';
            this.form = {
                supplier_id: @js((string) $defaultSupplierId),
                purchase_date: @js(date('Y-m-d')),
                item_name: '',
                quantity: '',
                unit: 'kg',
                total_cost: 0,
                notes: '',
            };
            this.open = true;
            this.$nextTick(() => {
                window.resetModalFormState(this.$refs.modalForm);
                window.setSelect2Value(this.$refs.supplierSelect, this.form.supplier_id);
                window.setAutoNumericValue(this.$refs.qtyInput, '', { min: 0.01 });
                window.setAutoNumericValue(this.$refs.costInput, 0, { min: 0 });
            });
        },
        openEdit(payload) {
            this.mode = 'edit';
            this.title = payload.title || 'Edit Pembelian';
            this.action = payload.action;
            this.deleteAction = payload.deleteAction || '';
            this.form = {
                supplier_id: String(payload.data.supplier_id ?? ''),
                purchase_date: payload.data.purchase_date ?? '',
                item_name: payload.data.item_name ?? '',
                quantity: payload.data.quantity ?? '',
                unit: payload.data.unit ?? 'kg',
                total_cost: payload.data.total_cost ?? 0,
                notes: payload.data.notes ?? '',
            };
            this.open = true;
            this.$nextTick(() => {
                window.resetModalFormState(this.$refs.modalForm);
                window.setSelect2Value(this.$refs.supplierSelect, this.form.supplier_id);
                window.setAutoNumericValue(this.$refs.qtyInput, this.form.quantity, { min: 0.01 });
                window.setAutoNumericValue(this.$refs.costInput, this.form.total_cost, { min: 0 });
            });
        },
        init() {
            @if ($hasError)
                this.mode = @js(old('_modal_mode', 'create'));
                this.title = @js(old('_modal_title', old('_modal_mode') === 'edit' ? 'Edit Pembelian' : 'Catat Barang Datang (Lunas)'));
                this.action = @js(old('_modal_action', route('purchases.store')));
                this.deleteAction = @js(old('_modal_delete_action', ''));
                this.form = {
                    supplier_id: @js((string) old('supplier_id', $defaultSupplierId)),
                    purchase_date: @js(old('purchase_date', date('Y-m-d'))),
                    item_name: @js(old('item_name', '')),
                    quantity: @js(old('quantity', '')),
                    unit: @js(old('unit', 'kg')),
                    total_cost: @js((int) old('total_cost', 0)),
                    notes: @js(old('notes', '')),
                };
                this.open = true;
                this.$nextTick(() => {
                    window.setSelect2Value(this.$refs.supplierSelect, this.form.supplier_id);
                    window.setAutoNumericValue(this.$refs.qtyInput, this.form.quantity, { min: 0.01 });
                    window.setAutoNumericValue(this.$refs.costInput, this.form.total_cost, { min: 0 });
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
            <p class="text-sm text-slate-500 mt-0.5">Pencatatan penerimaan barang dari supplier berstatus Lunas.</p>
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
                    <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                @endforeach
            </select>
            <button type="button" id="filter-reset" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Reset</button>
        </div>

        <table id="purchases-table" class="w-full text-left text-xs">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Tanggal</th>
                    <th>Supplier</th>
                    <th>Nama Bahan</th>
                    <th class="text-right">Qty</th>
                    <th class="text-right">Total Biaya</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    <x-form-modal show="open" title-expr="title" max-width="2xl">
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
                            <option value="{{ $sup->id }}">{{ $sup->name }}{{ !$sup->is_active ? ' (Nonaktif)' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Penerimaan <span class="text-rose-500">*</span></label>
                    <input type="date" name="purchase_date" x-model="form.purchase_date" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Bahan / Barang <span class="text-rose-500">*</span></label>
                <input type="text" name="item_name" x-model="form.item_name" placeholder="Misal: Daging Sapi Segar, Beras Pandan Wangi" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kuantitas <span class="text-rose-500">*</span></label>
                    <input type="text" inputmode="decimal" x-ref="qtyInput" data-autonumeric="decimal" data-min="0.01" name="quantity" value="" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Satuan <span class="text-rose-500">*</span></label>
                    <input type="text" name="unit" x-model="form.unit" placeholder="kg / ikat / dus" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Total Biaya Faktur (Rp) <span class="text-rose-500">*</span></label>
                    <input type="text" inputmode="numeric" x-ref="costInput" data-autonumeric="currency" data-min="0" name="total_cost" value="0" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Penerimaan</label>
                <textarea name="notes" rows="2" x-model="form.notes" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none"></textarea>
            </div>

            <div class="pt-4 flex items-center justify-end gap-2.5">
                <button type="button" @click="open = false" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-sm font-semibold transition-colors cursor-pointer" x-text="mode === 'edit' ? 'Simpan Perubahan' : 'Simpan (Lunas)'"></button>
            </div>
        </form>

        <div x-show="mode === 'edit'">
            <x-delete-modal action-expr="deleteAction" title="Hapus Data Pembelian" />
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
            { data: 'item_name', name: 'item_name' },
            { data: 'quantity', name: 'quantity', className: 'text-right' },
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
