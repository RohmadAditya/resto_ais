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
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <input type="date" name="date" value="{{ request('date') }}" class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs">
            <select name="employee_id" class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs">
                <option value="">Semua Pegawai</option>
                @foreach ($employees as $emp)
                    <option value="{{ $emp->id }}" @selected(request('employee_id') == $emp->id)>{{ $emp->name }}</option>
                @endforeach
            </select>
            <select name="status" class="rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-xs">
                <option value="">Semua Status</option>
                @foreach (\App\Models\Attendance::STATUSES as $key => $label)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 text-xs font-semibold">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-100 text-slate-400 font-semibold">
                        <th class="py-3">Tanggal</th>
                        <th class="py-3">Pegawai</th>
                        <th class="py-3">Shift</th>
                        <th class="py-3">Masuk / Pulang</th>
                        <th class="py-3">Jarak GPS</th>
                        <th class="py-3">Status</th>
                        <th class="py-3 text-right">Lembur Disetujui</th>
                        <th class="py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($attendances as $att)
                        <tr class="hover:bg-slate-50/70" x-data="{ editModal: false }">
                            <td class="py-3.5 tabular-nums text-slate-600">{{ $att->attendance_date->format('d/m/Y') }}</td>
                            <td class="py-3.5">
                                <div class="flex items-center gap-2.5">
                                    @if ($att->selfie_path)
                                        <a href="{{ asset('storage/' . $att->selfie_path) }}" target="_blank" class="w-8 h-8 rounded-lg overflow-hidden border border-slate-200 shrink-0">
                                            <img src="{{ asset('storage/' . $att->selfie_path) }}" alt="Selfie" class="w-full h-full object-cover">
                                        </a>
                                    @endif
                                    <span class="font-semibold text-slate-800">{{ $att->employee?->name ?? '-' }}</span>
                                </div>
                            </td>
                            <td class="py-3.5 text-slate-600">{{ $att->shift_name_snapshot }}</td>
                            <td class="py-3.5 tabular-nums">{{ $att->clock_in_at?->format('H:i') ?? '-' }} / {{ $att->clock_out_at?->format('H:i') ?? '-' }}</td>
                            <td class="py-3.5 tabular-nums text-slate-500">{{ $att->distance_meters !== null ? $att->distance_meters . ' m' : '-' }}</td>
                            <td class="py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $att->status === 'on_time' ? 'bg-emerald-50 text-emerald-700' : ($att->status === 'alpha' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">
                                    {{ $att->statusLabel() }}
                                </span>
                            </td>
                            <td class="py-3.5 text-right font-bold tabular-nums text-[#1E1B4B]">{{ number_format($att->approved_overtime_hours, 1) }} jam</td>
                            <td class="py-3.5 text-right">
                                <button @click="editModal = true" type="button" class="inline-flex items-center rounded-lg bg-indigo-50 hover:bg-indigo-100 text-[#1E1B4B] px-3 py-1.5 font-semibold">
                                    Koreksi / Lembur
                                </button>

                                {{-- Modal Koreksi & Persetujuan Lembur Manual --}}
                                <div x-show="editModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 text-left">
                                    <div @click.outside="editModal = false" class="w-full max-w-md rounded-2xl bg-white border border-slate-200 p-6 shadow-xl">
                                        <h3 class="text-base font-bold text-slate-900">Koreksi &amp; Lembur — {{ $att->employee?->name }}</h3>
                                        <p class="text-xs text-slate-500 mt-0.5">Tanggal: {{ $att->attendance_date->format('d/m/Y') }}</p>

                                        <form method="POST" action="{{ route('absensi.recap.correct', $att) }}" class="mt-4 space-y-3">
                                            @csrf
                                            @method('PUT')
                                            <div class="grid grid-cols-2 gap-3">
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Shift</label>
                                                    <select name="shift_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                                                        @foreach ($shifts as $shift)
                                                            <option value="{{ $shift->id }}" @selected($att->shift_id == $shift->id)>{{ $shift->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                                                    <select name="status" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                                                        @foreach (\App\Models\Attendance::STATUSES as $key => $label)
                                                            <option value="{{ $key }}" @selected($att->status === $key)>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700 mb-1">Jam Lembur Disetujui (Manual)</label>
                                                <input type="number" step="0.5" min="0" max="24" name="approved_overtime_hours" value="{{ $att->approved_overtime_hours }}" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Lembur</label>
                                                <input type="text" name="overtime_notes" value="{{ $att->overtime_notes }}" placeholder="Misal: Lembur persiapan acara" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Koreksi</label>
                                                <input type="text" name="correction_notes" value="{{ $att->correction_notes }}" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                                            </div>
                                            <div class="flex justify-end gap-2 pt-2">
                                                <button @click="editModal = false" type="button" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600">Batal</button>
                                                <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#1E1B4B] hover:bg-[#27245C] text-white px-4 py-2 text-xs font-semibold">Simpan</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-8 text-center text-slate-400">Belum ada data rekap kehadiran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $attendances->links() }}</div>
    </div>
</div>
@endsection
