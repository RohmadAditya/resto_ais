@extends('layouts.app')

@section('title', 'Menu & Paket')
@section('breadcrumb', 'Master Data / Menu & Paket')

@section('content')
@php
    $hasError = $errors->any() && in_array(old('_modal_mode'), ['create', 'edit'], true);
    $defaultCatId = $categories->first()?->id ?? '';
@endphp
<div
    class="space-y-5"
    x-data="{
        open: false,
        mode: 'create',
        title: 'Tambah Menu & Paket',
        action: @js(route('master.menus.store')),
        deleteAction: '',
        form: {
            code: '',
            category_id: @js((string) $defaultCatId),
            name: '',
            type: 'single_portion',
            selling_price: 0,
            stock_qty: 0,
            low_stock_threshold: 5,
            package_items_text: '',
            is_active: true,
        },
        openCreate() {
            this.mode = 'create';
            this.title = 'Tambah Menu & Paket';
            this.action = @js(route('master.menus.store'));
            this.deleteAction = '';
            this.form = {
                code: '',
                category_id: @js((string) $defaultCatId),
                name: '',
                type: 'single_portion',
                selling_price: 0,
                stock_qty: 0,
                low_stock_threshold: 5,
                package_items_text: '',
                is_active: true,
            };
            this.open = true;
            this.$nextTick(() => {
                window.resetModalFormState(this.$refs.modalForm);
                window.setSelect2Value(this.$refs.categorySelect, this.form.category_id);
                window.setSelect2Value(this.$refs.typeSelect, this.form.type);
                window.setAutoNumericValue(this.$refs.priceInput, 0, { min: 0 });
                window.setAutoNumericValue(this.$refs.stockInput, 0, { min: 0 });
                window.setAutoNumericValue(this.$refs.thresholdInput, 5, { min: 0 });
            });
        },
        openEdit(payload) {
            this.mode = 'edit';
            this.title = payload.title || 'Edit Menu & Paket';
            this.action = payload.action;
            this.deleteAction = payload.deleteAction || '';
            this.form = {
                code: payload.data.code ?? '',
                category_id: String(payload.data.category_id ?? ''),
                name: payload.data.name ?? '',
                type: payload.data.type ?? 'single_portion',
                selling_price: payload.data.selling_price ?? 0,
                stock_qty: payload.data.stock_qty ?? 0,
                low_stock_threshold: payload.data.low_stock_threshold ?? 0,
                package_items_text: payload.data.package_items_text ?? '',
                is_active: Boolean(payload.data.is_active),
            };
            this.open = true;
            this.$nextTick(() => {
                window.resetModalFormState(this.$refs.modalForm);
                window.setSelect2Value(this.$refs.categorySelect, this.form.category_id);
                window.setSelect2Value(this.$refs.typeSelect, this.form.type);
                window.setAutoNumericValue(this.$refs.priceInput, this.form.selling_price, { min: 0 });
                window.setAutoNumericValue(this.$refs.stockInput, this.form.stock_qty, { min: 0 });
                window.setAutoNumericValue(this.$refs.thresholdInput, this.form.low_stock_threshold, { min: 0 });
            });
        },
        init() {
            @if ($hasError)
                this.mode = @js(old('_modal_mode', 'create'));
                this.title = @js(old('_modal_title', old('_modal_mode') === 'edit' ? 'Edit Menu & Paket' : 'Tambah Menu & Paket'));
                this.action = @js(old('_modal_action', route('master.menus.store')));
                this.deleteAction = @js(old('_modal_delete_action', ''));
                this.form = {
                    code: @js(old('code', '')),
                    category_id: @js((string) old('category_id', $defaultCatId)),
                    name: @js(old('name', '')),
                    type: @js(old('type', 'single_portion')),
                    selling_price: @js((int) old('selling_price', 0)),
                    stock_qty: @js((int) old('stock_qty', 0)),
                    low_stock_threshold: @js((int) old('low_stock_threshold', 5)),
                    package_items_text: @js(old('package_items_text', '')),
                    is_active: @js((bool) old('is_active', false)),
                };
                this.open = true;
                this.$nextTick(() => {
                    window.setSelect2Value(this.$refs.categorySelect, this.form.category_id);
                    window.setSelect2Value(this.$refs.typeSelect, this.form.type);
                    window.setAutoNumericValue(this.$refs.priceInput, this.form.selling_price, { min: 0 });
                    window.setAutoNumericValue(this.$refs.stockInput, this.form.stock_qty, { min: 0 });
                    window.setAutoNumericValue(this.$refs.thresholdInput, this.form.low_stock_threshold, { min: 0 });
                });
            @elseif ($initialEdit)
                this.openEdit(@js($initialEdit));
            @elseif (request()->boolean('create'))
                this.openCreate();
            @endif
        }
    }"
    @open-menu-edit.window="openEdit($event.detail)"
>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Menu &amp; Paket</h1>
            <p class="text-sm text-slate-500 mt-0.5">Katalog hidangan prasmanan (potong stok) &amp; paket menu (tanpa potong stok).</p>
        </div>
        <button type="button" @click="openCreate()" class="inline-flex items-center justify-center rounded-full bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-xs font-semibold transition-colors cursor-pointer">
            + Tambah Menu
        </button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <div class="flex flex-wrap items-center gap-3">
            <select id="filter-category" class="dt-filter rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </select>
            <select id="filter-type" class="dt-filter rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                <option value="">Semua Jenis</option>
                <option value="single_portion">Porsi Tunggal</option>
                <option value="package">Paket Menu</option>
            </select>
            <button type="button" id="filter-reset" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Reset</button>
        </div>

        <table id="menus-table" class="w-full text-left text-xs">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Menu</th>
                    <th>Kategori</th>
                    <th>Jenis</th>
                    <th class="text-right">Harga Jual</th>
                    <th class="text-right">Stok</th>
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
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Menu <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" x-model="form.code" placeholder="Misal: LK-004" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm uppercase focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori <span class="text-rose-500">*</span></label>
                    <select name="category_id" x-ref="categorySelect" x-model="form.category_id" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Menu / Paket <span class="text-rose-500">*</span></label>
                <input type="text" name="name" x-model="form.name" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Menu <span class="text-rose-500">*</span></label>
                    <select name="type" x-ref="typeSelect" x-model="form.type" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                        <option value="single_portion">Porsi Tunggal (Potong Stok)</option>
                        <option value="package">Paket Menu (Tidak Potong Stok)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Harga Jual (Rp) <span class="text-rose-500">*</span></label>
                    <input type="text" inputmode="numeric" x-ref="priceInput" data-autonumeric="currency" data-min="0" name="selling_price" value="0" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </div>

            <div x-show="form.type === 'single_portion'" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1" x-text="mode === 'edit' ? 'Stok Saat Ini (Porsi)' : 'Stok Awal (Porsi)'"></label>
                    <input type="text" inputmode="numeric" x-ref="stockInput" data-autonumeric="integer" data-min="0" name="stock_qty" value="0" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Batas Stok Menipis</label>
                    <input type="text" inputmode="numeric" x-ref="thresholdInput" data-autonumeric="integer" data-min="0" name="low_stock_threshold" value="5" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </div>

            <div x-show="form.type === 'package'" x-cloak>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Rincian Menu dalam Paket (1 baris per item)</label>
                <textarea name="package_items_text" rows="4" x-model="form.package_items_text" placeholder="Nasi Putih&#10;Ayam Goreng Lengkuas&#10;Es Teh Manis" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none"></textarea>
            </div>

            <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded border-slate-300 text-[#5D3A1A]">
                <span>Aktif Dijual di POS</span>
            </label>

            <div class="pt-4 flex items-center justify-end gap-2.5">
                <button type="button" @click="open = false" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-sm font-semibold transition-colors cursor-pointer" x-text="mode === 'edit' ? 'Simpan Perubahan' : 'Simpan'"></button>
            </div>
        </form>

        <div x-show="mode === 'edit'">
            <x-delete-modal action-expr="deleteAction" title="Hapus Menu & Paket" />
        </div>
    </x-form-modal>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const table = window.initServerDataTable('#menus-table', {
        ajaxUrl: @json(route('master.menus.index')),
        order: [[1, 'asc']],
        extraData: (d) => {
            d.category_id = document.getElementById('filter-category').value;
            d.type = document.getElementById('filter-type').value;
        },
        columns: [
            { data: 'code', name: 'code' },
            { data: 'name', name: 'name' },
            { data: 'category_name', name: 'category_name', orderable: false },
            { data: 'type', name: 'type' },
            { data: 'selling_price', name: 'selling_price', className: 'text-right' },
            { data: 'stock_qty', name: 'stock_qty', className: 'text-right' },
            { data: 'is_active', name: 'is_active', searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-right' },
        ],
    });
    window.bindDataTableFilters(table, '.dt-filter', '#filter-reset');

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-open-edit]');
        if (!btn) return;
        window.dispatchEvent(new CustomEvent('open-menu-edit', { detail: JSON.parse(btn.dataset.openEdit) }));
    });
});
</script>
@endpush
