@extends('layouts.app')

@section('title', 'Edit Pegawai')
@section('breadcrumb', 'Pengaturan / Pegawai & Hak Akses / Edit')

@section('content')
<div class="max-w-2xl space-y-6">
    <div>
        <div class="text-xs text-slate-400 mb-1"><a href="{{ route('master.employees.index') }}" class="hover:text-[#5D3A1A]">Pegawai &amp; Hak Akses</a> / Edit</div>
        <h1 class="text-2xl font-bold text-slate-900">Edit Pegawai: {{ $employee->name }}</h1>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs">
        <form method="POST" action="{{ route('master.employees.update', $employee) }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $employee->name) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Username Login <span class="text-rose-500">*</span></label>
                    <input type="text" name="username" value="{{ old('username', $employee->username) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Telepon / WA</label>
                    <input type="text" name="phone" value="{{ old('phone', $employee->phone) }}" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Email (Opsional)</label>
                    <input type="email" name="email" value="{{ old('email', $employee->email) }}" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Peran RBAC <span class="text-rose-500">*</span></label>
                    <select name="role" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                        @foreach (\App\Models\User::ROLES as $key => $label)
                            <option value="{{ $key }}" @selected(old('role', $employee->role) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Shift Default (Opsional)</label>
                    <select name="default_shift_id" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                        <option value="">-- Pilih Shift --</option>
                        @foreach ($shifts as $shift)
                            <option value="{{ $shift->id }}" @selected(old('default_shift_id', $employee->default_shift_id) == $shift->id)>{{ $shift->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Gaji Pokok (Rp) <span class="text-rose-500">*</span></label>
                    <input type="text" inputmode="numeric" data-autonumeric="currency" data-min="0" name="base_salary" value="{{ old('base_salary', (int) $employee->base_salary) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Mulai Bekerja</label>
                    <input type="date" name="joined_at" value="{{ old('joined_at', $employee->joined_at?->format('Y-m-d')) }}" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
            </div>

            <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $employee->is_active)) class="rounded border-slate-300 text-[#5D3A1A]">
                <span>Akun Aktif</span>
            </label>

            <div class="pt-4 flex items-center gap-3">
                <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-sm font-semibold transition-colors">Simpan Perubahan</button>
                <a href="{{ route('master.employees.index') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</a>
            </div>
        </form>

        {{-- Reset Password Section (PRD BAB 4.7.E) --}}
        <div class="mt-8 pt-6 border-t border-slate-200">
            <h2 class="text-sm font-bold text-slate-900 mb-3">Reset Kata Sandi Pegawai</h2>
            <form method="POST" action="{{ route('master.employees.reset-password', $employee) }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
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
                <button type="submit" data-loading-text="Mereset..." class="rounded-xl bg-amber-500 hover:bg-amber-600 text-white px-4 py-2 text-xs font-semibold transition-colors">
                    Reset Password
                </button>
            </form>
        </div>

        <x-delete-modal :action="route('master.employees.destroy', $employee)" title="Hapus Akun Pegawai" message="Minimal 1 akun Owner harus tetap aktif (Proteksi Anti-Lockout)." />
    </div>
</div>
@endsection
