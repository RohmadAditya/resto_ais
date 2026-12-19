@extends('layouts.app')

@section('title', 'Kategori Reservasi')
@section('breadcrumb', 'Master Data / Kategori Reservasi')

@section('content')
@php
    $hasError = $errors->any() && in_array(old('_modal_mode'), ['create', 'edit'], true);
@endphp
<div
    class="space-y-5"
    x-data="{
        open: false,
        mode: 'create',
        title: 'Tambah Kategori Reservasi',
        action: @js(route('master.reservation-categories.store')),
        deleteAction: '',
        form: {
            name: '',
            sort_order: 0,
            is_active: true,
        },
        openCreate() {
            this.mode = 'create';
            this.title = 'Tambah Kategori Reservasi';
            this.action = @js(route('master.reservation-categories.store'));
            this.deleteAction = '';
            this.form = { name: '', sort_order: 0, is_active: true };
            this.open = true;
            this.$nextTick(() => {
                window.resetModalFormState(this.$refs.modalForm);
                window.setAutoNumericValue(this.$refs.sortOrderInput, 0, { min: 0 });
            });
        },
        openEdit(payload) {
            this.mode = 'edit';
            this.title = payload.title || 'Edit Kategori Reservasi';
            this.action = payload.action;
            this.deleteAction = payload.deleteAction || '';
            this.form = {
                name: payload.data.name ?? '',
                sort_order: payload.data.sort_order ?? 0,
                is_active: Boolean(payload.data.is_active),
            };
            this.open = true;
            this.$nextTick(() => {
                window.resetModalFormState(this.$refs.modalForm);
                window.setAutoNumericValue(this.$refs.sortOrderInput, this.form.sort_order, { min: 0 });
            });
        },
        init() {
            @if ($hasError)
                this.mode = @js(old('_modal_mode', 'create'));
                this.title = @js(old('_modal_title', old('_modal_mode') === 'edit' ? 'Edit Kategori Reservasi' : 'Tambah Kategori Reservasi'));
                this.action = @js(old('_modal_action', route('master.reservation-categories.store')));
                this.deleteAction = @js(old('_modal_delete_action', ''));
                this.form = {
                    name: @js(old('name', '')),
                    sort_order: @js((int) old('sort_order', 0)),
                    is_active: @js((bool) old('is_active', false)),
                };
                this.open = true;
                this.$nextTick(() => {
                    window.setAutoNumericValue(this.$refs.sortOrderInput, this.form.sort_order, { min: 0 });
                });
            @elseif ($initialEdit)
                this.openEdit(@js($initialEdit));
            @elseif (request()->boolean('create'))
                this.openCreate();
            @endif
        }
    }"
    @open-reservation-category-edit.window="openEdit($event.detail)"
>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Kategori Reservasi</h1>
            <p class="text-sm text-slate-500 mt-0.5">Master data jenis acara untuk form reservasi dan filter laporan reservasi.</p>
        </div>
        <button type="button" @click="openCreate()" class="inline-flex items-center justify-center rounded-full bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-xs font-semibold transition-colors cursor-pointer">
            + Tambah Kategori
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

        <table id="reservation-categories-table" class="w-full text-left text-xs">
            <thead>
                <tr>
                    <th>Urutan</th>
                    <th>Nama Kategori Acara</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    <x-form-modal show="open" title-expr="title" max-width="lg">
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
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Kategori Acara <span class="text-rose-500">*</span></label>
                <input type="text" name="name" x-model="form.name" required placeholder="Misal: Wedding, Arisan, Corporate Meeting" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Urutan Tampil <span class="text-rose-500">*</span></label>
                <input type="text" inputmode="numeric" x-ref="sortOrderInput" data-autonumeric="integer" data-min="0" name="sort_order" value="0" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
            </div>
            <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded border-slate-300 text-[#5D3A1A]">
                <span>Status Aktif</span>
            </label>

            <div class="pt-4 flex items-center justify-end gap-2.5">
                <button type="button" @click="open = false" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-sm font-semibold transition-colors cursor-pointer" x-text="mode === 'edit' ? 'Simpan Perubahan' : 'Simpan'"></button>
            </div>
        </form>

        <div x-show="mode === 'edit'">
            <x-delete-modal action-expr="deleteAction" title="Hapus Kategori Reservasi" />
        </div>
    </x-form-modal>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const table = window.initServerDataTable('#reservation-categories-table', {
        ajaxUrl: @json(route('master.reservation-categories.index')),
        order: [[0, 'asc'], [1, 'asc']],
        extraData: (d) => {
            d.status = document.getElementById('filter-status').value;
        },
        columns: [
            { data: 'sort_order', name: 'sort_order' },
            { data: 'name', name: 'name' },
            { data: 'is_active', name: 'is_active', searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-right' },
        ],
    });
    window.bindDataTableFilters(table, '.dt-filter', '#filter-reset');

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-open-edit]');
        if (!btn) return;
        window.dispatchEvent(new CustomEvent('open-reservation-category-edit', { detail: JSON.parse(btn.dataset.openEdit) }));
    });
});
</script>
@endpush
