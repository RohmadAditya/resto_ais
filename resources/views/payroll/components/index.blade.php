@extends('layouts.app')

@section('title', 'Pengaturan Komponen Gaji')
@section('breadcrumb', 'SDM & Payroll / Komponen Gaji')

@section('content')
@php
    $hasError = $errors->any() && in_array(old('_modal_mode'), ['create', 'edit'], true);
    $defaultType = array_key_first(\App\Models\PayrollComponent::TYPES);
    $defaultScheme = array_key_first(\App\Models\PayrollComponent::SCHEMES);
@endphp
<div
    class="space-y-5"
    x-data="{
        open: false,
        mode: 'create',
        title: 'Tambah Komponen Gaji',
        action: @js(route('payroll.components.store')),
        deleteAction: '',
        form: {
            name: '',
            type: @js($defaultType),
            calculation_scheme: @js($defaultScheme),
            default_amount: 0,
            is_active: true,
        },
        openCreate() {
            this.mode = 'create';
            this.title = 'Tambah Komponen Gaji';
            this.action = @js(route('payroll.components.store'));
            this.deleteAction = '';
            this.form = { name: '', type: @js($defaultType), calculation_scheme: @js($defaultScheme), default_amount: 0, is_active: true };
            this.open = true;
            this.$nextTick(() => {
                window.resetModalFormState(this.$refs.modalForm);
                window.setSelect2Value(this.$refs.typeSelect, this.form.type);
                window.setSelect2Value(this.$refs.schemeSelect, this.form.calculation_scheme);
                window.setAutoNumericValue(this.$refs.amountInput, 0, { min: 0 });
            });
        },
        openEdit(payload) {
            this.mode = 'edit';
            this.title = payload.title || 'Edit Komponen Gaji';
            this.action = payload.action;
            this.deleteAction = payload.deleteAction || '';
            this.form = {
                name: payload.data.name ?? '',
                type: payload.data.type ?? @js($defaultType),
                calculation_scheme: payload.data.calculation_scheme ?? @js($defaultScheme),
                default_amount: payload.data.default_amount ?? 0,
                is_active: Boolean(payload.data.is_active),
            };
            this.open = true;
            this.$nextTick(() => {
                window.resetModalFormState(this.$refs.modalForm);
                window.setSelect2Value(this.$refs.typeSelect, this.form.type);
                window.setSelect2Value(this.$refs.schemeSelect, this.form.calculation_scheme);
                window.setAutoNumericValue(this.$refs.amountInput, this.form.default_amount, { min: 0 });
            });
        },
        init() {
            @if ($hasError)
                this.mode = @js(old('_modal_mode', 'create'));
                this.title = @js(old('_modal_title', old('_modal_mode') === 'edit' ? 'Edit Komponen Gaji' : 'Tambah Komponen Gaji'));
                this.action = @js(old('_modal_action', route('payroll.components.store')));
                this.deleteAction = @js(old('_modal_delete_action', ''));
                this.form = {
                    name: @js(old('name', '')),
                    type: @js(old('type', $defaultType)),
                    calculation_scheme: @js(old('calculation_scheme', $defaultScheme)),
                    default_amount: @js((int) old('default_amount', 0)),
                    is_active: @js((bool) old('is_active', false)),
                };
                this.open = true;
                this.$nextTick(() => {
                    window.setSelect2Value(this.$refs.typeSelect, this.form.type);
                    window.setSelect2Value(this.$refs.schemeSelect, this.form.calculation_scheme);
                    window.setAutoNumericValue(this.$refs.amountInput, this.form.default_amount, { min: 0 });
                });
            @elseif ($initialEdit)
                this.openEdit(@js($initialEdit));
            @elseif (request()->boolean('create'))
                this.openCreate();
            @endif
        }
    }"
    @open-payroll-component-edit.window="openEdit($event.detail)"
>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Pengaturan Komponen Gaji</h1>
            <p class="text-sm text-slate-500 mt-0.5">Formula dinamis tunjangan makan, transport, lembur, dan potongan keterlambatan/alpha.</p>
        </div>
        <button type="button" @click="openCreate()" class="inline-flex items-center justify-center rounded-full bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-xs font-semibold transition-colors cursor-pointer">
            + Tambah Komponen
        </button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <table id="payroll-components-table" class="w-full text-left text-xs">
            <thead>
                <tr>
                    <th>Nama Komponen</th>
                    <th>Tipe</th>
                    <th>Skema Perhitungan</th>
                    <th class="text-right">Nilai Default</th>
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
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Komponen <span class="text-rose-500">*</span></label>
                <input type="text" name="name" x-model="form.name" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tipe Komponen <span class="text-rose-500">*</span></label>
                    <select name="type" x-ref="typeSelect" x-model="form.type" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                        @foreach (\App\Models\PayrollComponent::TYPES as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Skema Perhitungan <span class="text-rose-500">*</span></label>
                    <select name="calculation_scheme" x-ref="schemeSelect" x-model="form.calculation_scheme" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                        @foreach (\App\Models\PayrollComponent::SCHEMES as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nilai Default (Rp) <span class="text-rose-500">*</span></label>
                <input type="text" inputmode="numeric" x-ref="amountInput" data-autonumeric="currency" data-min="0" name="default_amount" value="0" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
            </div>
            <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded border-slate-300 text-[#5D3A1A]">
                <span>Komponen Aktif</span>
            </label>

            <div class="pt-4 flex items-center justify-end gap-2.5">
                <button type="button" @click="open = false" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-sm font-semibold transition-colors cursor-pointer" x-text="mode === 'edit' ? 'Simpan Perubahan' : 'Simpan'"></button>
            </div>
        </form>

        <div x-show="mode === 'edit'">
            <x-delete-modal action-expr="deleteAction" title="Hapus Komponen Gaji" />
        </div>
    </x-form-modal>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    window.initServerDataTable('#payroll-components-table', {
        ajaxUrl: @json(route('payroll.components')),
        order: [[1, 'asc'], [0, 'asc']],
        columns: [
            { data: 'name', name: 'name' },
            { data: 'type', name: 'type' },
            { data: 'calculation_scheme', name: 'calculation_scheme' },
            { data: 'default_amount', name: 'default_amount', className: 'text-right' },
            { data: 'is_active', name: 'is_active', searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-right' },
        ],
    });

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-open-edit]');
        if (!btn) return;
        window.dispatchEvent(new CustomEvent('open-payroll-component-edit', { detail: JSON.parse(btn.dataset.openEdit) }));
    });
});
</script>
@endpush
