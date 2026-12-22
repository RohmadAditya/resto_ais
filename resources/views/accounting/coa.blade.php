@extends('layouts.app')

@section('title', 'Chart of Accounts (COA)')
@section('breadcrumb', 'Akuntansi / COA')

@section('content')
<div class="space-y-5" x-data="{ open: false }">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Chart of Accounts (COA)</h1>
            <p class="text-sm text-slate-500 mt-0.5">Daftar akun akuntansi berbasis skema SiAkurat ({{ $coas->count() }} akun).</p>
        </div>
        <button type="button" @click="open = true" class="inline-flex items-center justify-center rounded-full bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-xs font-semibold transition-colors cursor-pointer">
            + Tambah Akun COA
        </button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <form method="GET" action="{{ route('accounting.coa.index') }}" class="flex flex-wrap items-center gap-3">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari kode / nama akun..." class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
            <select name="tipe_coa_id" class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                <option value="">Semua Tipe Akun</option>
                @foreach ($tipeCoas as $tipe)
                    <option value="{{ $tipe->id }}" @selected(request('tipe_coa_id') == $tipe->id)>{{ $tipe->nama }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-xl bg-[#5D3A1A] text-white px-4 py-2 text-xs font-semibold">Filter</button>
            <a href="{{ route('accounting.coa.index') }}" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Reset</a>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 text-slate-500">
                    <tr>
                        <th class="py-2.5 pr-4">Kode</th>
                        <th class="py-2.5 pr-4">Nama Akun</th>
                        <th class="py-2.5 pr-4">Tipe COA</th>
                        <th class="py-2.5 pr-4">Jenis</th>
                        <th class="py-2.5 pr-4">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($coas as $coa)
                        <tr class="{{ $coa->is_postable ? '' : 'bg-slate-50/70 font-semibold' }}">
                            <td class="py-2.5 pr-4 tabular-nums font-mono text-slate-700">{{ $coa->kode }}</td>
                            <td class="py-2.5 pr-4 {{ $coa->is_postable ? 'pl-4 text-slate-800' : 'text-slate-900' }}">{{ $coa->nama }}</td>
                            <td class="py-2.5 pr-4 text-slate-600">{{ $coa->tipeCoa?->nama ?? $coa->tipe_coa }}</td>
                            <td class="py-2.5 pr-4">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $coa->is_postable ? 'bg-blue-50 text-blue-700' : 'bg-amber-50 text-[#5D3A1A]' }}">
                                    {{ $coa->is_postable ? 'Posting' : 'Header' }}
                                </span>
                            </td>
                            <td class="py-2.5 pr-4">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $coa->status_aktif ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $coa->status_aktif ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-slate-400">Belum ada data COA.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-form-modal show="open" title-expr="'Tambah Akun COA'" max-width="lg">
        <form method="POST" action="{{ route('accounting.coa.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Akun <span class="text-rose-500">*</span></label>
                    <input type="text" name="kode" required placeholder="Misal: 6-1003" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tipe COA <span class="text-rose-500">*</span></label>
                    <select name="tipe_coa_id" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">
                        @foreach ($tipeCoas as $tipe)
                            <option value="{{ $tipe->id }}">{{ $tipe->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Akun <span class="text-rose-500">*</span></label>
                <input type="text" name="nama" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Induk (Parent COA)</label>
                <select name="parent_coa" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">
                    <option value="">— Tanpa Induk —</option>
                    @foreach ($parentCoas as $p)
                        <option value="{{ $p->id }}">{{ $p->kode }} — {{ $p->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-6">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="is_postable" value="1" checked class="rounded border-slate-300 text-[#5D3A1A]">
                    <span>Akun Posting</span>
                </label>
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="status_aktif" value="1" checked class="rounded border-slate-300 text-[#5D3A1A]">
                    <span>Aktif</span>
                </label>
            </div>
            <div class="pt-3 flex justify-end gap-2">
                <button type="button" @click="open = false" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600">Batal</button>
                <button type="submit" class="rounded-xl bg-[#5D3A1A] text-white px-5 py-2 text-sm font-semibold">Simpan</button>
            </div>
        </form>
    </x-form-modal>
</div>
@endsection
