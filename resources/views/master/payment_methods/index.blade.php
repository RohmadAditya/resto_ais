@extends('layouts.app')

@section('title', 'Metode Pembayaran')
@section('breadcrumb', 'Master Data / Metode Pembayaran')

@section('content')
@php
    $hasError = $errors->any() && in_array(old('_modal_mode'), ['create', 'edit'], true);
@endphp
<div
    class="space-y-5"
    x-data="{
        open: false,
        mode: 'create',
        title: 'Tambah Metode Pembayaran',
        action: @js(route('master.payment-methods.store')),
        deleteAction: '',
        form: {
            name: '',
            type: 'non_cash',
            sort_order: 0,
            account_info: '',
            requires_reference: false,
            is_active: true,
        },
        openCreate() {
            this.mode = 'create';
            this.title = 'Tambah Metode Pembayaran';
            this.action = @js(route('master.payment-methods.store'));
            this.deleteAction = '';
            this.form = { name: '', type: 'non_cash', sort_order: 0, account_info: '', requires_reference: false, is_active: true };
            this.open = true;
            this.$nextTick(() => {
                window.resetModalFormState(this.$refs.modalForm);
                window.setSelect2Value(this.$refs.typeSelect, 'non_cash');
                window.setAutoNumericValue(this.$refs.sortOrderInput, 0, { min: 0 });
            });
        },
        openEdit(payload) {
            this.mode = 'edit';
            this.title = payload.title || 'Edit Metode Pembayaran';
            this.action = payload.action;
            this.deleteAction = payload.deleteAction || '';
            this.form = {
                name: payload.data.name ?? '',
                type: payload.data.type ?? 'non_cash',
                sort_order: payload.data.sort_order ?? 0,
                account_info: payload.data.account_info ?? '',
                requires_reference: Boolean(payload.data.requires_reference),
                is_active: Boolean(payload.data.is_active),
            };
            this.open = true;
            this.$nextTick(() => {
                window.resetModalFormState(this.$refs.modalForm);
                window.setSelect2Value(this.$refs.typeSelect, this.form.type);
                window.setAutoNumericValue(this.$refs.sortOrderInput, this.form.sort_order, { min: 0 });
            });
        },
        init() {
            @if ($hasError)
                this.mode = @js(old('_modal_mode', 'create'));
                this.title = @js(old('_modal_title', old('_modal_mode') === 'edit' ? 'Edit Metode Pembayaran' : 'Tambah Metode Pembayaran'));
                this.action = @js(old('_modal_action', route('master.payment-methods.store')));
                this.deleteAction = @js(old('_modal_delete_action', ''));
                this.form = {
                    name: @js(old('name', '')),
                    type: @js(old('type', 'non_cash')),
                    sort_order: @js((int) old('sort_order', 0)),
                    account_info: @js(old('account_info', '')),
                    requires_reference: @js((bool) old('requires_reference', false)),
                    is_active: @js((bool) old('is_active', false)),
                };
                this.open = true;
                this.$nextTick(() => {
                    window.setSelect2Value(this.$refs.typeSelect, this.form.type);
                    window.setAutoNumericValue(this.$refs.sortOrderInput, this.form.sort_order, { min: 0 });
                });
            @elseif ($initialEdit)
                this.openEdit(@js($initialEdit));
            @elseif (request()->boolean('create'))
                this.openCreate();
            @endif
        }
    }"
    @open-payment-method-edit.window="openEdit($event.detail)"
>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Metode Pembayaran</h1>
            <p class="text-sm text-slate-500 mt-0.5">Pengelolaan metode pembayaran aktif yang tampil pada layar Kasir (POS).</p>
        </div>
        <button type="button" @click="openCreate()" class="inline-flex items-center justify-center rounded-full bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-xs font-semibold transition-colors cursor-pointer">
            + Tambah Metode
        </button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <table id="payment-methods-table" class="w-full text-left text-xs">
            <thead>
                <tr>
                    <th>Urutan</th>
                    <th>Nama Metode</th>
                    <th>Tipe</th>
                    <th>Info Rekening / Terminal</th>
                    <th>Wajib Ref</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    <x-form-modal show="open" title-expr="title" max-width="xl">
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
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Metode <span class="text-rose-500">*</span></label>
                <input type="text" name="name" x-model="form.name" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tipe Pembayaran <span class="text-rose-500">*</span></label>
                    <select name="type" x-ref="typeSelect" x-model="form.type" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                        <option value="non_cash">Non-Tunai</option>
                        <option value="cash">Tunai</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Urutan Tampil <span class="text-rose-500">*</span></label>
                    <input type="text" inputmode="numeric" x-ref="sortOrderInput" data-autonumeric="integer" data-min="0" name="sort_order" value="0" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Informasi Rekening / Terminal</label>
                <input type="text" name="account_info" x-model="form.account_info" placeholder="Misal: BCA 1234567890 a.n. Bu Ais" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
            </div>
            <div class="space-y-2">
                <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" name="requires_reference" value="1" x-model="form.requires_reference" class="rounded border-slate-300 text-[#5D3A1A]">
                    <span>Wajib Input Nomor Referensi / Approval Code</span>
                </label>
                <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded border-slate-300 text-[#5D3A1A]">
                    <span>Status Aktif</span>
                </label>
            </div>

            <div class="pt-4 flex items-center justify-end gap-2.5">
                <button type="button" @click="open = false" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-sm font-semibold transition-colors cursor-pointer" x-text="mode === 'edit' ? 'Simpan Perubahan' : 'Simpan'"></button>
            </div>
        </form>

        <div x-show="mode === 'edit'">
            <x-delete-modal action-expr="deleteAction" title="Hapus Metode Pembayaran" message="Minimal 1 metode pembayaran harus tetap aktif agar kasir (POS) tidak terkunci." />
        </div>
    </x-form-modal>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    window.initServerDataTable('#payment-methods-table', {
        ajaxUrl: @json(route('master.payment-methods.index')),
        order: [[0, 'asc'], [1, 'asc']],
        columns: [
            { data: 'sort_order', name: 'sort_order' },
            { data: 'name', name: 'name' },
            { data: 'type', name: 'type' },
            { data: 'account_info', name: 'account_info' },
            { data: 'requires_reference', name: 'requires_reference', searchable: false },
            { data: 'is_active', name: 'is_active', searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-right' },
        ],
    });

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-open-edit]');
        if (!btn) return;
        window.dispatchEvent(new CustomEvent('open-payment-method-edit', { detail: JSON.parse(btn.dataset.openEdit) }));
    });
});
</script>
@endpush
