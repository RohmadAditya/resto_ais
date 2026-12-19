@extends('layouts.app')

@section('title', 'Data Supplier')
@section('breadcrumb', 'Master Data / Data Supplier')

@section('content')
@php
    $hasError = $errors->any() && in_array(old('_modal_mode'), ['create', 'edit'], true);
@endphp
<div
    class="space-y-5"
    x-data="{
        open: false,
        mode: 'create',
        title: 'Tambah Supplier',
        action: @js(route('master.suppliers.store')),
        deleteAction: '',
        form: {
            name: '',
            pic_name: '',
            phone: '',
            commodity_category: '',
            address: '',
            is_active: true,
        },
        openCreate() {
            this.mode = 'create';
            this.title = 'Tambah Supplier';
            this.action = @js(route('master.suppliers.store'));
            this.deleteAction = '';
            this.form = { name: '', pic_name: '', phone: '', commodity_category: '', address: '', is_active: true };
            this.open = true;
            this.$nextTick(() => window.resetModalFormState(this.$refs.modalForm));
        },
        openEdit(payload) {
            this.mode = 'edit';
            this.title = payload.title || 'Edit Supplier';
            this.action = payload.action;
            this.deleteAction = payload.deleteAction || '';
            this.form = {
                name: payload.data.name ?? '',
                pic_name: payload.data.pic_name ?? '',
                phone: payload.data.phone ?? '',
                commodity_category: payload.data.commodity_category ?? '',
                address: payload.data.address ?? '',
                is_active: Boolean(payload.data.is_active),
            };
            this.open = true;
            this.$nextTick(() => window.resetModalFormState(this.$refs.modalForm));
        },
        init() {
            @if ($hasError)
                this.mode = @js(old('_modal_mode', 'create'));
                this.title = @js(old('_modal_title', old('_modal_mode') === 'edit' ? 'Edit Supplier' : 'Tambah Supplier'));
                this.action = @js(old('_modal_action', route('master.suppliers.store')));
                this.deleteAction = @js(old('_modal_delete_action', ''));
                this.form = {
                    name: @js(old('name', '')),
                    pic_name: @js(old('pic_name', '')),
                    phone: @js(old('phone', '')),
                    commodity_category: @js(old('commodity_category', '')),
                    address: @js(old('address', '')),
                    is_active: @js((bool) old('is_active', false)),
                };
                this.open = true;
            @elseif ($initialEdit)
                this.openEdit(@js($initialEdit));
            @elseif (request()->boolean('create'))
                this.openCreate();
            @endif
        }
    }"
    @open-supplier-edit.window="openEdit($event.detail)"
>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Data Supplier</h1>
            <p class="text-sm text-slate-500 mt-0.5">Direktori rekanan penyedia bahan makanan dan operasional dapur.</p>
        </div>
        <button type="button" @click="openCreate()" class="inline-flex items-center justify-center rounded-full bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-xs font-semibold transition-colors cursor-pointer">
            + Tambah Supplier
        </button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <div class="flex flex-wrap items-center gap-3">
            <select id="filter-status" class="dt-filter rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                <option value="">Semua Status</option>
                <option value="1">Aktif</option>
                <option value="0">Nonaktif</option>
            </select>
            <button type="button" id="filter-reset" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Reset</button>
        </div>

        <table id="suppliers-table" class="w-full text-left text-xs">
            <thead>
                <tr>
                    <th>Nama Supplier</th>
                    <th>PIC</th>
                    <th>Telepon / WA</th>
                    <th>Komoditas</th>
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

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Perusahaan / Rekanan <span class="text-rose-500">*</span></label>
                <input type="text" name="name" x-model="form.name" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama PIC</label>
                    <input type="text" name="pic_name" x-model="form.pic_name" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Telepon / WhatsApp</label>
                    <input type="text" name="phone" x-model="form.phone" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Klasifikasi Komoditas</label>
                <input type="text" name="commodity_category" x-model="form.commodity_category" placeholder="Misal: Daging & Ayam, Sayuran, Minuman" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Fisik</label>
                <textarea name="address" rows="3" x-model="form.address" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none"></textarea>
            </div>
            <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded border-slate-300 text-[#5D3A1A]">
                <span>Supplier Aktif</span>
            </label>

            <div class="pt-4 flex items-center justify-end gap-2.5">
                <button type="button" @click="open = false" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-sm font-semibold transition-colors cursor-pointer" x-text="mode === 'edit' ? 'Simpan Perubahan' : 'Simpan'"></button>
            </div>
        </form>

        <div x-show="mode === 'edit'">
            <x-delete-modal action-expr="deleteAction" title="Hapus Data Supplier" message="Supplier yang sudah memiliki riwayat transaksi pembelian tidak dapat dihapus (ubah status menjadi Nonaktif)." />
        </div>
    </x-form-modal>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const table = window.initServerDataTable('#suppliers-table', {
        ajaxUrl: @json(route('master.suppliers.index')),
        order: [[0, 'asc']],
        extraData: (d) => {
            d.status = document.getElementById('filter-status').value;
        },
        columns: [
            { data: 'name', name: 'name' },
            { data: 'pic_name', name: 'pic_name' },
            { data: 'phone', name: 'phone' },
            { data: 'commodity_category', name: 'commodity_category' },
            { data: 'is_active', name: 'is_active', searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-right' },
        ],
    });
    window.bindDataTableFilters(table, '.dt-filter', '#filter-reset');

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-open-edit]');
        if (!btn) return;
        window.dispatchEvent(new CustomEvent('open-supplier-edit', { detail: JSON.parse(btn.dataset.openEdit) }));
    });
});
</script>
@endpush
