@extends('layouts.app')

@section('title', 'Profil Saya')
@section('breadcrumb', 'Profil Saya & Ubah Kata Sandi')

@section('content')
<div class="max-w-3xl space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Profil Saya</h1>
        <p class="text-sm text-slate-500 mt-0.5">Informasi akun dan pembaruan kata sandi pribadi.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
        <div>
            <div class="text-xs text-slate-400">Username Login</div>
            <div class="font-semibold text-slate-800 mt-0.5">{{ $user->username }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-400">Email</div>
            <div class="font-semibold text-slate-800 mt-0.5">{{ $user->email ?: '-' }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-400">Peran (Role)</div>
            <div class="font-semibold text-slate-800 mt-0.5">{{ $user->roleLabel() }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-400">Shift Default</div>
            <div class="font-semibold text-slate-800 mt-0.5">{{ $user->defaultShift?->name ?? 'Belum ditentukan' }}</div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-6">
        <h2 class="text-base font-semibold text-slate-900 mb-4">Ubah Kata Sandi</h2>
        <form method="POST" action="{{ route('profile.password') }}" class="space-y-4 max-w-md">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Saat Ini</label>
                <input type="password" name="current_password" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Baru</label>
                <input type="password" name="password" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Konfirmasi Kata Sandi Baru</label>
                <input type="password" name="password_confirmation" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">
            </div>
            <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-sm font-semibold transition-colors">
                Simpan Kata Sandi
            </button>
        </form>
    </div>
</div>
@endsection
