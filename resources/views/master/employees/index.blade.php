@extends('layouts.app')

@section('title', 'Pegawai & Hak Akses')
@section('breadcrumb', 'Pengaturan / Pegawai & Hak Akses')

@section('content')
@php
    $hasError = $errors->any() && in_array(old('_modal_mode'), ['create', 'edit'], true);
    $defaultRole = array_key_first(\App\Models\User::ROLES);
@endphp
<div
    class="space-y-5"
    x-data="{
        open: false,
        mode: 'create',
        title: 'Tambah Pegawai',
        action: @js(route('master.employees.store')),
        deleteAction: '',
        resetPasswordAction: '',
        form: {
            name: '',
            username: '',
            phone: '',
            email: '',
            role: @js($defaultRole),
            default_shift_id: '',
            base_salary: 0,
            joined_at: @js(date('Y-m-d')),
            is_active: true,
        },
        openCreate() {
            this.mode = 'create';
            this.title = 'Tambah Pegawai';
            this.action = @js(route('master.employees.store'));
            this.deleteAction = '';
            this.resetPasswordAction = '';
            this.form = {
                name: '',
                username: '',
                phone: '',
                email: '',
                role: @js($defaultRole),
                default_shift_id: '',
                base_salary: 0,
                joined_at: @js(date('Y-m-d')),
                is_active: true,
            };
            this.open = true;
            this.$nextTick(() => {
                window.resetModalFormState(this.$refs.modalForm);
                window.setSelect2Value(this.$refs.roleSelect, this.form.role);
                window.setSelect2Value(this.$refs.shiftSelect, '');
                window.setAutoNumericValue(this.$refs.salaryInput, 0, { min: 0 });
            });
        },
        openEdit(payload) {
            this.mode = 'edit';
            this.title = payload.title || 'Edit Pegawai';
            this.action = payload.action;
            this.deleteAction = payload.deleteAction || '';
            this.resetPasswordAction = payload.resetPasswordAction || '';
            this.form = {
                name: payload.data.name ?? '',
                username: payload.data.username ?? '',
                phone: payload.data.phone ?? '',
                email: payload.data.email ?? '',
                role: payload.data.role ?? @js($defaultRole),
                default_shift_id: String(payload.data.default_shift_id ?? ''),
                base_salary: payload.data.base_salary ?? 0,
                joined_at: payload.data.joined_at ?? '',
                is_active: Boolean(payload.data.is_active),
            };
            this.open = true;
            this.$nextTick(() => {
                window.resetModalFormState(this.$refs.modalForm);
                if (this.$refs.resetPwdForm) {
                    window.resetModalFormState(this.$refs.resetPwdForm);
                    this.$refs.resetPwdForm.reset();
                }
                window.setSelect2Value(this.$refs.roleSelect, this.form.role);
                window.setSelect2Value(this.$refs.shiftSelect, this.form.default_shift_id);
                window.setAutoNumericValue(this.$refs.salaryInput, this.form.base_salary, { min: 0 });
            });
        },
        init() {
            @if ($hasError)
                this.mode = @js(old('_modal_mode', 'create'));
                this.title = @js(old('_modal_title', old('_modal_mode') === 'edit' ? 'Edit Pegawai' : 'Tambah Pegawai'));
                this.action = @js(old('_modal_action', route('master.employees.store')));
                this.deleteAction = @js(old('_modal_delete_action', ''));
                this.resetPasswordAction = @js(old('_modal_reset_action', ''));
                this.form = {
                    name: @js(old('name', '')),
                    username: @js(old('username', '')),
                    phone: @js(old('phone', '')),
                    email: @js(old('email', '')),
                    role: @js(old('role', $defaultRole)),
                    default_shift_id: @js((string) old('default_shift_id', '')),
                    base_salary: @js((int) old('base_salary', 0)),
                    joined_at: @js(old('joined_at', date('Y-m-d'))),
                    is_active: @js((bool) old('is_active', false)),
                };
                this.open = true;
                this.$nextTick(() => {
                    window.setSelect2Value(this.$refs.roleSelect, this.form.role);
                    window.setSelect2Value(this.$refs.shiftSelect, this.form.default_shift_id);
                    window.setAutoNumericValue(this.$refs.salaryInput, this.form.base_salary, { min: 0 });
                });
            @elseif ($initialEdit)
                this.openEdit(@js($initialEdit));
            @elseif (request()->boolean('create'))
                this.openCreate();
            @endif
        }
    }"
    @open-employee-edit.window="openEdit($event.detail)"
>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Pegawai &amp; Hak Akses</h1>
            <p class="text-sm text-slate-500 mt-0.5">Manajemen akun staf, penugasan 5 peran RBAC, shift default, dan gaji pokok.</p>
        </div>
        <button type="button" @click="openCreate()" class="inline-flex items-center justify-center rounded-full bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-xs font-semibold transition-colors cursor-pointer">
            + Tambah Pegawai
        </button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <div class="flex flex-wrap items-center gap-3">
            <select id="filter-role" class="dt-filter rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                <option value="">Semua Role</option>
                @foreach (\App\Models\User::ROLES as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            <button type="button" id="filter-reset" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Reset</button>
        </div>

        <table id="employees-table" class="w-full text-left text-xs">
            <thead>
                <tr>
                    <th>Nama Pegawai</th>
                    <th>Username</th>
                    <th>Role RBAC</th>
                    <th>Shift Default</th>
                    <th class="text-right">Gaji Pokok</th>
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
            <input type="hidden" name="_modal_reset_action" :value="resetPasswordAction">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" x-model="form.name" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Username Login <span class="text-rose-500">*</span></label>
                    <input type="text" name="username" x-model="form.username" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Telepon / WA</label>
                    <input type="text" name="phone" x-model="form.phone" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Email (Opsional)</label>
                    <input type="email" name="email" x-model="form.email" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Peran RBAC <span class="text-rose-500">*</span></label>
                    <select name="role" x-ref="roleSelect" x-model="form.role" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                        @foreach (\App\Models\User::ROLES as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Shift Default (Opsional)</label>
                    <select name="default_shift_id" x-ref="shiftSelect" x-model="form.default_shift_id" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                        <option value="">-- Pilih Shift --</option>
                        @foreach ($shifts as $shift)
                            <option value="{{ $shift->id }}">{{ $shift->name }} ({{ substr($shift->start_time, 0, 5) }}–{{ substr($shift->end_time, 0, 5) }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Gaji Pokok (Rp) <span class="text-rose-500">*</span></label>
                    <input type="text" inputmode="numeric" x-ref="salaryInput" data-autonumeric="currency" data-min="0" name="base_salary" value="0" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Mulai Bekerja</label>
                    <input type="date" name="joined_at" x-model="form.joined_at" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </div>

            <template x-if="mode === 'create'">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Awal <span class="text-rose-500">*</span></label>
                    <input type="password" name="password" required minlength="6" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </template>

            <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded border-slate-300 text-[#5D3A1A]">
                <span>Akun Aktif</span>
            </label>

            <div class="pt-4 flex items-center justify-end gap-2.5">
                <button type="button" @click="open = false" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-sm font-semibold transition-colors cursor-pointer" x-text="mode === 'edit' ? 'Simpan Perubahan' : 'Simpan'"></button>
            </div>
        </form>

        <div x-show="mode === 'edit'">
            {{-- Reset Password Section (PRD BAB 4.7.E) --}}
            <div class="mt-8 pt-6 border-t border-slate-200">
                <h2 class="text-sm font-bold text-slate-900 mb-3">Reset Kata Sandi Pegawai</h2>
                <form x-ref="resetPwdForm" method="POST" :action="resetPasswordAction" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Baru</label>
                        <input type="password" name="new_password" required minlength="6" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Konfirmasi Sandi</label>
                        <input type="password" name="new_password_confirmation" required minlength="6" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                    </div>
                    <button type="submit" data-loading-text="Mereset..." class="rounded-xl bg-amber-500 hover:bg-amber-600 text-white px-4 py-2 text-xs font-semibold transition-colors cursor-pointer">
                        Reset Password
                    </button>
                </form>
            </div>

            <x-delete-modal action-expr="deleteAction" title="Hapus Akun Pegawai" message="Minimal 1 akun Owner harus tetap aktif (Proteksi Anti-Lockout)." />
        </div>
    </x-form-modal>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const table = window.initServerDataTable('#employees-table', {
        ajaxUrl: @json(route('master.employees.index')),
        order: [[0, 'asc']],
        extraData: (d) => {
            d.role = document.getElementById('filter-role').value;
        },
        columns: [
            { data: 'name', name: 'name' },
            { data: 'username', name: 'username' },
            { data: 'role', name: 'role' },
            { data: 'shift_name', name: 'shift_name', orderable: false },
            { data: 'base_salary', name: 'base_salary', className: 'text-right' },
            { data: 'is_active', name: 'is_active', searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-right' },
        ],
    });
    window.bindDataTableFilters(table, '.dt-filter', '#filter-reset');

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-open-edit]');
        if (!btn) return;
        window.dispatchEvent(new CustomEvent('open-employee-edit', { detail: JSON.parse(btn.dataset.openEdit) }));
    });
});
</script>
@endpush
