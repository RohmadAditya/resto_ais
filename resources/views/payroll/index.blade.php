@extends('layouts.app')

@section('title', 'Payroll & Slip Gaji')
@section('breadcrumb', 'SDM & Payroll / Payroll & Slip Gaji')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Payroll &amp; Slip Gaji</h1>
            <p class="text-sm text-slate-500 mt-0.5">Total Beban Gaji Periode Terpilih: <strong id="total-payroll-expense" class="text-[#5D3A1A] tabular-nums">Rp {{ number_format($totalPayrollExpense, 0, ',', '.') }}</strong></p>
        </div>

        <form method="POST" action="{{ route('payroll.generate') }}" class="flex items-center gap-2">
            @csrf
            <select name="month" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold">
                @foreach (range(1, 12) as $m)
                    <option value="{{ $m }}" @selected($month == $m)>{{ \Illuminate\Support\Carbon::create(2026, $m, 1)->translatedFormat('F') }}</option>
                @endforeach
            </select>
            <input type="number" name="year" value="{{ $year }}" min="2024" max="2100" class="w-20 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold">
            <button type="submit" data-loading-text="Menghitung..." class="rounded-full bg-[#5D3A1A] hover:bg-[#442911] text-white px-4 py-2 text-xs font-semibold">
                Generate Draf Gaji
            </button>
        </form>
    </div>

    {{-- Filter Periode --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <div class="flex flex-wrap items-center gap-3">
            <select id="filter-month" class="dt-filter rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                @foreach (range(1, 12) as $m)
                    <option value="{{ $m }}" @selected($month == $m)>{{ \Illuminate\Support\Carbon::create(2026, $m, 1)->translatedFormat('F') }}</option>
                @endforeach
            </select>
            <input type="number" id="filter-year" value="{{ $year }}" min="2024" max="2100" class="dt-filter w-24 rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
        </div>

        <table id="payroll-table" class="w-full text-left text-xs">
            <thead>
                <tr>
                    <th>Pegawai</th>
                    <th class="text-right">Hadir</th>
                    <th class="text-right">Lembur</th>
                    <th class="text-right">Gaji Pokok</th>
                    <th class="text-right">Tunjangan</th>
                    <th class="text-right">Potongan</th>
                    <th class="text-right">Take-Home Pay</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

{{-- Reusable Modal Penyesuaian Gaji --}}
<div
    x-data="{ open: false, url: '', employee: '', amount: 0, notes: '' }"
    @open-adjust-modal.window="url = $event.detail.url; employee = $event.detail.employee; amount = $event.detail.amount; notes = $event.detail.notes; open = true; $nextTick(() => window.setAutoNumericValue($refs.adjustAmount, amount))"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 text-left"
>
    <div @click.outside="open = false" class="w-full max-w-md rounded-2xl bg-white border border-slate-200 p-6 shadow-xl">
        <h3 class="text-base font-bold text-slate-900">Penyesuaian Gaji — <span x-text="employee"></span></h3>
        <form method="POST" :action="url" class="mt-4 space-y-3">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nominal Penyesuaian (+ Bonus / - Potongan)</label>
                <input type="text" inputmode="numeric" x-ref="adjustAmount" data-autonumeric="currency-signed" name="adjustment_amount" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs tabular-nums">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Penyesuaian</label>
                <input type="text" name="adjustment_notes" x-model="notes" placeholder="Misal: Bonus kerajinan / Kasbon" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button @click="open = false" type="button" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600">Batal</button>
                <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#5D3A1A] text-white px-4 py-2 text-xs font-semibold">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const table = window.initServerDataTable('#payroll-table', {
        ajaxUrl: @json(route('payroll.index')),
        order: [[0, 'asc']],
        language: {
            emptyTable: 'Belum ada draf payroll untuk periode ini. Klik "Generate Draf Gaji".',
        },
        extraData: (d) => {
            d.month = document.getElementById('filter-month').value;
            d.year = document.getElementById('filter-year').value;
        },
        columns: [
            { data: 'employee_name', name: 'employee_name', orderable: false },
            { data: 'present_days', name: 'present_days', className: 'text-right' },
            { data: 'approved_overtime_hours', name: 'approved_overtime_hours', className: 'text-right' },
            { data: 'base_salary', name: 'base_salary', className: 'text-right' },
            { data: 'total_additions', name: 'total_additions', className: 'text-right' },
            { data: 'total_deductions', name: 'total_deductions', className: 'text-right' },
            { data: 'net_salary', name: 'net_salary', className: 'text-right' },
            { data: 'status', name: 'status' },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-right' },
        ],
    });

    table.on('xhr.dt', (e, settings, json) => {
        if (json && json.totalPayrollExpenseFormatted) {
            const el = document.getElementById('total-payroll-expense');
            if (el) el.textContent = json.totalPayrollExpenseFormatted;
        }
    });

    window.bindDataTableFilters(table, '.dt-filter');

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-open-adjust]');
        if (!btn) return;
        window.dispatchEvent(new CustomEvent('open-adjust-modal', { detail: JSON.parse(btn.dataset.openAdjust) }));
    });
});
</script>
@endpush
