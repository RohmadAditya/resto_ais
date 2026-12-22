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
            nama_supplier: '',
            kode_supplier: '',
            pic_name: '',
            phone: '',
            email_supplier: '',
            kategori_supplier: '',
            alamat_supplier: '',
            status_aktif: true,
        },
        openCreate() {
            this.mode = 'create';
            this.title = 'Tambah Supplier';
            this.action = @js(route('master.suppliers.store'));
            this.deleteAction = '';
            this.form = { nama_supplier: '', kode_supplier: '', pic_name: '', phone: '', email_supplier: '', kategori_supplier: '', alamat_supplier: '', status_aktif: true };
            this.open = true;
            this.$nextTick(() => window.resetModalFormState(this.$refs.modalForm));
        },
        openEdit(payload) {
            this.mode = 'edit';
            this.title = payload.title || 'Edit Supplier';
            this.action = payload.action;
            this.deleteAction = payload.deleteAction || '';
            this.form = {
                nama_supplier: payload.data.nama_supplier ?? '',
                kode_supplier: payload.data.kode_supplier ?? '',
                pic_name: payload.data.pic_name ?? '',
                phone: payload.data.phone ?? '',
                email_supplier: payload.data.email_supplier ?? '',
                kategori_supplier: payload.data.kategori_supplier ?? '',
                alamat_supplier: payload.data.alamat_supplier ?? '',
                status_aktif: Boolean(payload.data.status_aktif),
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
                    nama_supplier: @js(old('nama_supplier', '')),
                    kode_supplier: @js(old('kode_supplier', '')),
                    pic_name: @js(old('pic_name', '')),
                    phone: @js(old('phone', '')),
                    email_supplier: @js(old('email_supplier', '')),
                    kategori_supplier: @js(old('kategori_supplier', '')),
                    alamat_supplier: @js(old('alamat_supplier', '')),
                    status_aktif: @js((bool) old('status_aktif', false)),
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

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Perusahaan / Rekanan <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama_supplier" x-model="form.nama_supplier" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Supplier</label>
                    <input type="text" name="kode_supplier" x-model="form.kode_supplier" placeholder="Otomatis" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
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
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Email Supplier</label>
                    <input type="email" name="email_supplier" x-model="form.email_supplier" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori / Komoditas</label>
                    <input type="text" name="kategori_supplier" x-model="form.kategori_supplier" placeholder="Misal: Daging & Ayam, Sayuran" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Fisik</label>
                <textarea name="alamat_supplier" rows="3" x-model="form.alamat_supplier" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none"></textarea>
            </div>
            <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input type="checkbox" name="status_aktif" value="1" x-model="form.status_aktif" class="rounded border-slate-300 text-[#5D3A1A]">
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
            { data: 'nama_supplier', name: 'nama_supplier' },
            { data: 'pic_name', name: 'pic_name' },
            { data: 'phone', name: 'phone' },
            { data: 'kategori_supplier', name: 'kategori_supplier' },
            { data: 'status_aktif', name: 'status_aktif', searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-right' },
        ],
    });
    window.bindDataTableFilters(table, '.dt-filter', '#filter-reset');

    document.querySelector('#suppliers-table').addEventListener('click', (e) => {
        const btn = e.target.closest('[data-open-edit]');
        if (!btn) return;
        window.dispatchEvent(new CustomEvent('open-supplier-edit', { detail: JSON.parse(btn.dataset.openEdit) }));
    });
});
</script>
@endpush
