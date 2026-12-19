@extends('layouts.app')

@section('title', 'Shift Kerja')
@section('breadcrumb', 'Master Data / Shift Kerja')

@section('content')
@php
    $hasError = $errors->any() && in_array(old('_modal_mode'), ['create', 'edit'], true);
@endphp
<div
    class="space-y-5"
    x-data="{
        open: false,
        mode: 'create',
        title: 'Tambah Shift Kerja',
        action: @js(route('master.shifts.store')),
        deleteAction: '',
        form: {
            name: '',
            start_time: '07:00',
            end_time: '15:00',
            late_tolerance_minutes: 15,
            is_active: true,
        },
        openCreate() {
            this.mode = 'create';
            this.title = 'Tambah Shift Kerja';
            this.action = @js(route('master.shifts.store'));
            this.deleteAction = '';
            this.form = { name: '', start_time: '07:00', end_time: '15:00', late_tolerance_minutes: 15, is_active: true };
            this.open = true;
            this.$nextTick(() => {
                window.resetModalFormState(this.$refs.modalForm);
                window.setAutoNumericValue(this.$refs.lateTolInput, 15, { min: 0, max: 180 });
            });
        },
        openEdit(payload) {
            this.mode = 'edit';
            this.title = payload.title || 'Edit Shift Kerja';
            this.action = payload.action;
            this.deleteAction = payload.deleteAction || '';
            this.form = {
                name: payload.data.name ?? '',
                start_time: payload.data.start_time ?? '07:00',
                end_time: payload.data.end_time ?? '15:00',
                late_tolerance_minutes: payload.data.late_tolerance_minutes ?? 15,
                is_active: Boolean(payload.data.is_active),
            };
            this.open = true;
            this.$nextTick(() => {
                window.resetModalFormState(this.$refs.modalForm);
                window.setAutoNumericValue(this.$refs.lateTolInput, this.form.late_tolerance_minutes, { min: 0, max: 180 });
            });
        },
        init() {
            @if ($hasError)
                this.mode = @js(old('_modal_mode', 'create'));
                this.title = @js(old('_modal_title', old('_modal_mode') === 'edit' ? 'Edit Shift Kerja' : 'Tambah Shift Kerja'));
                this.action = @js(old('_modal_action', route('master.shifts.store')));
                this.deleteAction = @js(old('_modal_delete_action', ''));
                this.form = {
                    name: @js(old('name', '')),
                    start_time: @js(old('start_time', '07:00')),
                    end_time: @js(old('end_time', '15:00')),
                    late_tolerance_minutes: @js((int) old('late_tolerance_minutes', 15)),
                    is_active: @js((bool) old('is_active', true)),
                };
                this.open = true;
                this.$nextTick(() => {
                    window.setAutoNumericValue(this.$refs.lateTolInput, this.form.late_tolerance_minutes, { min: 0, max: 180 });
                });
            @elseif ($initialEdit)
                this.openEdit(@js($initialEdit));
            @elseif (request()->boolean('create'))
                this.openCreate();
            @endif
        }
    }"
    @open-shift-edit.window="openEdit($event.detail)"
>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Shift Kerja</h1>
            <p class="text-sm text-slate-500 mt-0.5">Kelola data master jadwal multi-shift operasional restoran (minimal 1 shift aktif).</p>
        </div>
        <button type="button" @click="openCreate()" class="inline-flex items-center justify-center rounded-full bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-xs font-semibold transition-colors cursor-pointer">
            + Tambah Shift
        </button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <table id="shifts-table" class="w-full text-left text-xs">
            <thead>
                <tr>
                    <th>Nama Shift</th>
                    <th>Jam Masuk</th>
                    <th>Jam Pulang</th>
                    <th>Durasi</th>
                    <th>Toleransi Telat</th>
                    <th>Pegawai Default</th>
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
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Shift <span class="text-rose-500">*</span></label>
                <input type="text" name="name" x-model="form.name" placeholder="Misal: Shift Pagi" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Masuk <span class="text-rose-500">*</span></label>
                    <input type="time" name="start_time" x-model="form.start_time" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Pulang <span class="text-rose-500">*</span></label>
                    <input type="time" name="end_time" x-model="form.end_time" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Toleransi Telat (menit) <span class="text-rose-500">*</span></label>
                    <input type="text" inputmode="numeric" x-ref="lateTolInput" data-autonumeric="integer" data-min="0" data-max="180" name="late_tolerance_minutes" value="15" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </div>

            <div class="space-y-2">
                <input type="hidden" name="is_active" value="0">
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
            <x-delete-modal action-expr="deleteAction" title="Hapus Shift Kerja" message="Minimal 1 shift kerja harus tetap aktif agar absensi pegawai tidak terkunci. Data absensi historis tetap aman." />
        </div>
    </x-form-modal>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    window.initServerDataTable('#shifts-table', {
        ajaxUrl: @json(route('master.shifts.index')),
        order: [[1, 'asc'], [0, 'asc']],
        columns: [
            { data: 'name', name: 'name' },
            { data: 'start_time', name: 'start_time' },
            { data: 'end_time', name: 'end_time' },
            { data: 'duration', name: 'duration', orderable: false, searchable: false },
            { data: 'late_tolerance_minutes', name: 'late_tolerance_minutes', searchable: false },
            { data: 'employees_count', name: 'employees_count', orderable: false, searchable: false },
            { data: 'is_active', name: 'is_active', searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-right' },
        ],
    });

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-open-edit]');
        if (!btn) return;
        window.dispatchEvent(new CustomEvent('open-shift-edit', { detail: JSON.parse(btn.dataset.openEdit) }));
    });
});
</script>
@endpush
