@extends('layouts.app')

@section('title', 'Kasbank Penerimaan')
@section('breadcrumb', 'Akuntansi / Kasbank Penerimaan')

@section('content')
<div
    class="space-y-5"
    x-data="{
        open: @js($errors->any()),
        rows: [{ coa_id: '', nominal: '', catatan: '' }],
        addRow() { this.rows.push({ coa_id: '', nominal: '', catatan: '' }); },
        removeRow(i) { if (this.rows.length > 1) this.rows.splice(i, 1); },
        get total() { return this.rows.reduce((s, r) => s + (parseFloat(r.nominal) || 0), 0); }
    }"
>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Kasbank Penerimaan</h1>
            <p class="text-sm text-slate-500 mt-0.5">Catat kas/bank masuk di luar POS (modal, pendapatan lain) dengan jurnal otomatis.</p>
        </div>
        <button type="button" @click="open = true" class="inline-flex items-center justify-center rounded-full bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-xs font-semibold cursor-pointer">
            + Tambah Penerimaan
        </button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <form method="GET" action="{{ route('accounting.kasbank-penerimaan.index') }}" class="flex flex-wrap items-center gap-3">
            <input type="date" name="dari" value="{{ request('dari') }}" class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs">
            <input type="date" name="sampai" value="{{ request('sampai') }}" class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs">
            <button type="submit" class="rounded-xl bg-[#5D3A1A] text-white px-4 py-2 text-xs font-semibold">Filter</button>
            <a href="{{ route('accounting.kasbank-penerimaan.index') }}" class="rounded-xl bg-slate-100 text-slate-700 px-4 py-2 text-xs font-semibold">Reset</a>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 text-slate-500">
                    <tr>
                        <th class="py-2.5 pr-4">Nomor</th>
                        <th class="py-2.5 pr-4">Tanggal</th>
                        <th class="py-2.5 pr-4">Akun Kas / Bank</th>
                        <th class="py-2.5 pr-4">Keterangan</th>
                        <th class="py-2.5 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $item)
                        <tr>
                            <td class="py-2.5 pr-4 font-mono font-semibold text-slate-800">{{ $item->nomer }}</td>
                            <td class="py-2.5 pr-4 tabular-nums text-slate-600">{{ $item->tanggal?->format('d/m/Y') }}</td>
                            <td class="py-2.5 pr-4 text-slate-700">{{ $item->coa?->kode }} — {{ $item->coa?->nama }}</td>
                            <td class="py-2.5 pr-4 text-slate-600">{{ $item->keterangan }}</td>
                            <td class="py-2.5 text-right tabular-nums font-semibold text-emerald-700">Rp {{ number_format((float) $item->total, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-slate-400">Belum ada data kasbank penerimaan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $items->links() }}
    </div>

    <x-form-modal show="open" title-expr="'Tambah Kasbank Penerimaan'" max-width="2xl">
        <form method="POST" action="{{ route('accounting.kasbank-penerimaan.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal <span class="text-rose-500">*</span></label>
                    <input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Terima Ke (Kas/Bank) <span class="text-rose-500">*</span></label>
                    <select name="coa_id" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        @foreach ($kasbankCoas as $coa)
                            <option value="{{ $coa->id }}">{{ $coa->kode }} — {{ $coa->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan <span class="text-rose-500">*</span></label>
                <input type="text" name="keterangan" value="{{ old('keterangan') }}" required placeholder="Misal: Setoran modal tambahan" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
            </div>

            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <label class="text-xs font-semibold text-slate-700">Rincian Sumber Penerimaan (Kredit)</label>
                    <button type="button" @click="addRow()" class="text-xs font-semibold text-[#5D3A1A] hover:underline cursor-pointer">+ Tambah Baris</button>
                </div>
                <template x-for="(row, idx) in rows" :key="idx">
                    <div class="grid grid-cols-12 gap-2 items-center">
                        <div class="col-span-5">
                            <select :name="'items[' + idx + '][coa_id]'" x-model="row.coa_id" required class="w-full rounded-xl border border-slate-200 px-2.5 py-2 text-xs">
                                <option value="">— Pilih Akun —</option>
                                @foreach ($allCoas as $coa)
                                    <option value="{{ $coa->id }}">{{ $coa->kode }} — {{ $coa->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-3">
                            <input type="number" step="0.01" min="0.01" :name="'items[' + idx + '][nominal]'" x-model="row.nominal" required placeholder="Nominal" class="w-full rounded-xl border border-slate-200 px-2.5 py-2 text-xs text-right tabular-nums">
                        </div>
                        <div class="col-span-3">
                            <input type="text" :name="'items[' + idx + '][catatan]'" x-model="row.catatan" placeholder="Catatan" class="w-full rounded-xl border border-slate-200 px-2.5 py-2 text-xs">
                        </div>
                        <div class="col-span-1 text-right">
                            <button type="button" @click="removeRow(idx)" x-show="rows.length > 1" class="text-rose-500 font-bold cursor-pointer">&times;</button>
                        </div>
                    </div>
                </template>
            </div>

            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-3 flex justify-between text-xs text-emerald-900">
                <span>Total Penerimaan</span>
                <strong class="tabular-nums" x-text="'Rp ' + total.toLocaleString('id-ID')"></strong>
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" @click="open = false" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                <button type="submit" class="rounded-xl bg-[#5D3A1A] text-white px-5 py-2 text-sm font-semibold cursor-pointer">Simpan &amp; Jurnal</button>
            </div>
        </form>
    </x-form-modal>
</div>
@endsection
