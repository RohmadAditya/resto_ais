@extends('layouts.app')

@section('title', 'Barang Rusak / Basi (Waste)')
@section('breadcrumb', 'Stok & Pembelian / Barang Rusak / Waste')

@section('content')
@php
    $hasError = $errors->any() && old('_modal_mode') === 'create';
    $defaultMenuId = $menuItems->first()?->id ?? '';
    $defaultReason = array_key_first(\App\Models\StockMovementWaste::WASTE_REASONS);
@endphp
<div
    class="space-y-5"
    x-data="{
        open: false,
        form: {
            menu_item_id: @js((string) $defaultMenuId),
            quantity: 1,
            waste_reason: @js($defaultReason),
            notes: '',
        },
        openCreate() {
            this.form = {
                menu_item_id: @js((string) $defaultMenuId),
                quantity: 1,
                waste_reason: @js($defaultReason),
                notes: '',
            };
            this.open = true;
            this.$nextTick(() => {
                window.resetModalFormState(this.$refs.modalForm);
                window.setSelect2Value(this.$refs.menuSelect, this.form.menu_item_id);
                window.setSelect2Value(this.$refs.reasonSelect, this.form.waste_reason);
                window.setAutoNumericValue(this.$refs.qtyInput, 1, { min: 1 });
            });
        },
        init() {
            @if ($hasError)
                this.form = {
                    menu_item_id: @js((string) old('menu_item_id', $defaultMenuId)),
                    quantity: @js((int) old('quantity', 1)),
                    waste_reason: @js(old('waste_reason', $defaultReason)),
                    notes: @js(old('notes', '')),
                };
                this.open = true;
                this.$nextTick(() => {
                    window.setSelect2Value(this.$refs.menuSelect, this.form.menu_item_id);
                    window.setSelect2Value(this.$refs.reasonSelect, this.form.waste_reason);
                    window.setAutoNumericValue(this.$refs.qtyInput, this.form.quantity, { min: 1 });
                });
            @elseif (request()->boolean('create'))
                this.openCreate();
            @endif
        }
    }"
>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Barang Rusak / Basi (Waste)</h1>
            <p class="text-sm text-slate-500 mt-0.5">Total Estimasi Kerugian Waste (berdasarkan Harga Jual): <strong class="text-rose-600 tabular-nums">Rp {{ number_format($totalLossAmount, 0, ',', '.') }}</strong></p>
        </div>
        <button type="button" @click="openCreate()" class="inline-flex items-center justify-center rounded-full bg-[#5D3A1A] hover:bg-[#442911] text-white px-5 py-2.5 text-xs font-semibold transition-colors cursor-pointer">
            + Catat Waste
        </button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <div class="flex flex-wrap items-center gap-3">
            <select id="filter-reason" class="dt-filter rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                <option value="">Semua Alasan</option>
                @foreach (\App\Models\StockMovementWaste::WASTE_REASONS as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            <input type="date" id="filter-date" class="dt-filter rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
            <button type="button" id="filter-reset" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Reset</button>
        </div>

        <table id="waste-table" class="w-full text-left text-xs">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Menu</th>
                    <th>Kategori Insiden</th>
                    <th class="text-right">Porsi</th>
                    <th class="text-right">Estimasi Kerugian</th>
                    <th>Penanggung Jawab</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    <x-form-modal show="open" title="Catat Makanan Rusak / Basi (Waste)" max-width="xl">
        <p class="text-xs text-slate-500 mb-4">Nilai kerugian dihitung otomatis berdasarkan harga jual menu saat ini.</p>
        <form x-ref="modalForm" method="POST" action="{{ route('waste.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="_modal_mode" value="create">

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Menu Prasmanan (Porsi Tunggal) <span class="text-rose-500">*</span></label>
                <select name="menu_item_id" x-ref="menuSelect" x-model="form.menu_item_id" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                    @foreach ($menuItems as $item)
                        <option value="{{ $item->id }}">
                            {{ $item->name }} (Sisa: {{ $item->stock_qty }} porsi — Rp {{ number_format($item->selling_price, 0, ',', '.') }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah Porsi Waste <span class="text-rose-500">*</span></label>
                    <input type="text" inputmode="numeric" x-ref="qtyInput" data-autonumeric="integer" data-min="1" name="quantity" value="1" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori Insiden <span class="text-rose-500">*</span></label>
                    <select name="waste_reason" x-ref="reasonSelect" x-model="form.waste_reason" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none">
                        @foreach (\App\Models\StockMovementWaste::WASTE_REASONS as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Kejadian</label>
                <textarea name="notes" rows="2" x-model="form.notes" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#5D3A1A] focus:outline-none"></textarea>
            </div>

            <div class="pt-4 flex items-center justify-end gap-2.5">
                <button type="button" @click="open = false" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-rose-600 hover:bg-rose-700 text-white px-5 py-2.5 text-sm font-semibold transition-colors cursor-pointer">Catat Waste &amp; Potong Stok</button>
            </div>
        </form>
    </x-form-modal>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const table = window.initServerDataTable('#waste-table', {
        ajaxUrl: @json(route('waste.index')),
        order: [[0, 'desc']],
        extraData: (d) => {
            d.reason = document.getElementById('filter-reason').value;
            d.date = document.getElementById('filter-date').value;
        },
        columns: [
            { data: 'created_at', name: 'created_at' },
            { data: 'menu_name', name: 'menu_name', orderable: false },
            { data: 'waste_reason', name: 'waste_reason' },
            { data: 'quantity_change', name: 'quantity_change', className: 'text-right' },
            { data: 'estimated_loss_amount', name: 'estimated_loss_amount', className: 'text-right' },
            { data: 'creator_name', name: 'creator_name', orderable: false },
            { data: 'notes', name: 'notes' },
        ],
    });
    window.bindDataTableFilters(table, '.dt-filter', '#filter-reset');
});
</script>
@endpush
