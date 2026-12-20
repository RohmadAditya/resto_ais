@extends('layouts.app')

@section('title', 'Rekap Kehadiran & Lembur')
@section('breadcrumb', 'SDM & Payroll / Rekap Kehadiran')

@section('content')
<div class="space-y-5">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Rekap Kehadiran &amp; Persetujuan Lembur</h1>
        <p class="text-sm text-slate-500 mt-0.5">Monitoring swafoto, jarak GPS, koreksi shift, serta input/persetujuan jam lembur manual oleh SPV/Owner.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
        <div class="flex flex-wrap items-center gap-3">
            <input type="date" id="filter-date" class="dt-filter rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
            <select id="filter-employee" class="dt-filter rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                <option value="">Semua Pegawai</option>
                @foreach ($employees as $emp)
                    <option value="{{ $emp->id }}">{{ $emp->username }}</option>
                @endforeach
            </select>
            <select id="filter-status" class="dt-filter rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
                <option value="">Semua Status</option>
                @foreach (\App\Models\Attendance::STATUSES as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            <button type="button" id="filter-reset" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Reset</button>
        </div>

        <table id="attendance-recap-table" class="w-full text-left text-xs">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Pegawai</th>
                    <th>Shift</th>
                    <th>Masuk / Pulang</th>
                    <th>Jarak GPS</th>
                    <th>Status</th>
                    <th class="text-right">Lembur Disetujui</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

{{-- Reusable Modal Koreksi & Persetujuan Lembur Manual --}}
<div
    x-data="{ open: false, url: '', employee: '', date: '', shiftId: '', status: '', overtime: 0, overtimeNotes: '', correctionNotes: '' }"
    @open-recap-modal.window="
        url = $event.detail.url;
        employee = $event.detail.employee;
        date = $event.detail.date;
        shiftId = $event.detail.shift_id;
        status = $event.detail.status;
        overtime = $event.detail.approved_overtime_hours;
        overtimeNotes = $event.detail.overtime_notes;
        correctionNotes = $event.detail.correction_notes;
        open = true;
        $nextTick(() => {
            window.setSelect2Value($refs.shiftSelect, shiftId);
            window.setSelect2Value($refs.statusSelect, status);
            window.setAutoNumericValue($refs.overtimeInput, overtime, { min: 0, max: 24 });
        });
    "
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 text-left"
>
    <div @click.outside="open = false" class="w-full max-w-md rounded-2xl bg-white border border-slate-200 p-6 shadow-xl">
        <h3 class="text-base font-bold text-slate-900">Koreksi &amp; Lembur — <span x-text="employee"></span></h3>
        <p class="text-xs text-slate-500 mt-0.5">Tanggal: <span x-text="date"></span></p>

        <form method="POST" :action="url" class="mt-4 space-y-3">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Shift</label>
                    <select x-ref="shiftSelect" name="shift_id" x-model="shiftId" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                        @foreach ($shifts as $shift)
                            <option value="{{ $shift->id }}">{{ $shift->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                    <select x-ref="statusSelect" name="status" x-model="status" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                        @foreach (\App\Models\Attendance::STATUSES as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Lembur Disetujui (Manual)</label>
                <input type="text" inputmode="decimal" x-ref="overtimeInput" data-autonumeric="decimal" data-decimal-places="1" data-min="0" data-max="24" name="approved_overtime_hours" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs tabular-nums">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Lembur</label>
                <input type="text" name="overtime_notes" x-model="overtimeNotes" placeholder="Misal: Lembur persiapan acara" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Koreksi</label>
                <input type="text" name="correction_notes" x-model="correctionNotes" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button @click="open = false" type="button" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600">Batal</button>
                <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-4 py-2 text-xs font-semibold">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const table = window.initServerDataTable('#attendance-recap-table', {
        ajaxUrl: @json(route('absensi.recap')),
        order: [[0, 'desc']],
        pageLength: 10,
        extraData: (d) => {
            d.date = document.getElementById('filter-date').value;
            d.employee_id = document.getElementById('filter-employee').value;
            d.status = document.getElementById('filter-status').value;
        },
        columns: [
            { data: 'attendance_date', name: 'attendance_date' },
            { data: 'employee_name', name: 'employee_name', orderable: false },
            { data: 'shift_name_snapshot', name: 'shift_name_snapshot' },
            { data: 'in_out', name: 'in_out', orderable: false, searchable: false },
            { data: 'distance_meters', name: 'distance_meters' },
            { data: 'status', name: 'status' },
            { data: 'approved_overtime_hours', name: 'approved_overtime_hours', className: 'text-right' },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-right' },
        ],
    });
    window.bindDataTableFilters(table, '.dt-filter', '#filter-reset');

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-open-recap]');
        if (!btn) return;
        window.dispatchEvent(new CustomEvent('open-recap-modal', { detail: JSON.parse(btn.dataset.openRecap) }));
    });
});
</script>
@endpush
