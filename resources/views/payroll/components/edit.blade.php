@extends('layouts.app')

@section('title', 'Edit Komponen Gaji')
@section('breadcrumb', 'SDM & Payroll / Komponen Gaji / Edit')

@section('content')
<div class="max-w-2xl space-y-5">
    <div>
        <div class="text-xs text-slate-400 mb-1"><a href="{{ route('payroll.components') }}" class="hover:text-[#5D3A1A]">Komponen Gaji</a> / Edit</div>
        <h1 class="text-2xl font-bold text-slate-900">Edit Komponen: {{ $component->name }}</h1>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs">
        <form method="POST" action="{{ route('payroll.components.update', $component) }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Komponen <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $component->name) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tipe Komponen <span class="text-rose-500">*</span></label>
                    <select name="type" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                        @foreach (\App\Models\PayrollComponent::TYPES as $key => $label)
                            <option value="{{ $key }}" @selected(old('type', $component->type) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Skema Perhitungan <span class="text-rose-500">*</span></label>
                    <select name="calculation_scheme" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                        @foreach (\App\Models\PayrollComponent::SCHEMES as $key => $label)
                            <option value="{{ $key }}" @selected(old('calculation_scheme', $component->calculation_scheme) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nilai Default (Rp) <span class="text-rose-500">*</span></label>
                <input type="text" inputmode="numeric" data-autonumeric="currency" data-min="0" name="default_amount" value="{{ old('default_amount', (int) $component->default_amount) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
            </div>
            <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $component->is_active)) class="rounded border-slate-300 text-[#5D3A1A]">
                <span>Komponen Aktif</span>
            </label>

            <div class="pt-4 flex items-center gap-3">
                <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-sm font-semibold transition-colors">Simpan Perubahan</button>
                <a href="{{ route('payroll.components') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</a>
            </div>
        </form>

        <x-delete-modal :action="route('payroll.components.destroy', $component)" title="Hapus Komponen Gaji" />
    </div>
</div>
@endsection
