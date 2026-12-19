@extends('layouts.app')

@section('title', 'Pengaturan Resto')
@section('breadcrumb', 'Pengaturan / Pengaturan Resto')

@section('content')
<div class="max-w-4xl space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Pengaturan Resto</h1>
        <p class="text-sm text-slate-500 mt-0.5">Identitas struk thermal, tarif pajak PB1, parameter geofencing, dan jadwal multi-shift kerja.</p>
    </div>

    {{-- Form Pengaturan Utama --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs">
        <form method="POST" action="{{ route('settings.resto.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div>
                <h2 class="text-sm font-bold text-slate-900 mb-3">1. Identitas Struk Thermal</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Resto <span class="text-rose-500">*</span></label>
                        <input type="text" name="restaurant_name" value="{{ old('restaurant_name', $setting->restaurant_name) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Telepon Gerai</label>
                        <input type="text" name="phone" value="{{ old('phone', $setting->phone) }}" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Gerai</label>
                        <textarea name="address" rows="2" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">{{ old('address', $setting->address) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Kaki Struk</label>
                        <input type="text" name="receipt_footer" value="{{ old('receipt_footer', $setting->receipt_footer) }}" placeholder="Terima kasih atas kunjungan Anda!" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Lebar Kertas Thermal</label>
                        <select name="receipt_paper_width" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">
                            <option value="80mm" @selected(old('receipt_paper_width', $setting->receipt_paper_width) === '80mm')>80mm (Standar Kasir)</option>
                            <option value="58mm" @selected(old('receipt_paper_width', $setting->receipt_paper_width) === '58mm')>58mm (Mini Thermal)</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="pt-5 border-t border-slate-100">
                <h2 class="text-sm font-bold text-slate-900 mb-3">2. Konfigurasi Fiskal (PB1) &amp; Kategori Reservasi</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tarif PB1 (%)</label>
                        <input type="text" inputmode="decimal" data-autonumeric="decimal" data-min="0" data-max="100" name="pb1_rate" value="{{ old('pb1_rate', $setting->pb1_rate) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                    </div>
                    <div class="pt-4">
                        <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                            <input type="checkbox" name="pb1_enabled" value="1" @checked(old('pb1_enabled', $setting->pb1_enabled)) class="rounded border-slate-300 text-[#5D3A1A]">
                            <span>Aktifkan Pajak Restoran PB1 Otomatis</span>
                        </label>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori Acara Reservasi (pisahkan dengan koma)</label>
                        <input type="text" name="reservation_categories_text" value="{{ old('reservation_categories_text', implode(', ', $setting->reservation_categories ?? [])) }}" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">
                    </div>
                </div>
            </div>

            <div class="pt-5 border-t border-slate-100">
                <h2 class="text-sm font-bold text-slate-900 mb-3">3. Parameter Geofencing Absensi</h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Latitude</label>
                        <input type="text" name="latitude" value="{{ old('latitude', $setting->latitude) }}" placeholder="-6.200000" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Longitude</label>
                        <input type="text" name="longitude" value="{{ old('longitude', $setting->longitude) }}" placeholder="106.816666" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Radius Toleransi (Meter)</label>
                        <input type="text" inputmode="numeric" data-autonumeric="integer" data-min="10" data-max="5000" name="geofence_radius_meters" value="{{ old('geofence_radius_meters', $setting->geofence_radius_meters) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                    </div>
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" data-loading-text="Menyimpan..." class="rounded-xl bg-[#5D3A1A] hover:bg-[#442911] text-white px-6 py-2.5 text-sm font-semibold transition-colors">
                    Simpan Pengaturan Resto
                </button>
            </div>
        </form>
    </div>

    {{-- Manajemen Multi-Shift Kerja (PRD BAB 4.8) --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs space-y-5">
        <div>
            <h2 class="text-base font-bold text-slate-900">Pengaturan Multi-Shift Kerja</h2>
            <p class="text-xs text-slate-500 mt-0.5">Minimal 1 shift kerja harus tetap aktif.</p>
        </div>

        <form method="POST" action="{{ route('settings.shifts.store') }}" class="grid grid-cols-1 sm:grid-cols-5 gap-3 items-end bg-slate-50 p-4 rounded-xl border border-slate-200/70">
            @csrf
            <div class="sm:col-span-2">
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Shift</label>
                <input type="text" name="name" placeholder="Misal: Shift Malam" required class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Jam Masuk</label>
                <input type="time" name="start_time" required class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Jam Pulang</label>
                <input type="time" name="end_time" required class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs focus:border-[#5D3A1A] focus:outline-none">
            </div>
            <div class="flex gap-2 items-end">
                <div class="w-20">
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Telat (m)</label>
                    <input type="text" inputmode="numeric" data-autonumeric="integer" data-min="0" name="late_tolerance_minutes" value="15" required class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs tabular-nums focus:border-[#5D3A1A] focus:outline-none">
                </div>
                <button type="submit" data-loading-text="..." class="rounded-lg bg-[#5D3A1A] hover:bg-[#442911] text-white px-3.5 py-2 text-xs font-semibold shrink-0">+ Shift</button>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-100 text-slate-400 font-semibold">
                        <th class="py-2.5">Nama Shift</th>
                        <th class="py-2.5">Jam Masuk</th>
                        <th class="py-2.5">Jam Pulang</th>
                        <th class="py-2.5">Toleransi</th>
                        <th class="py-2.5">Status</th>
                        <th class="py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($shifts as $shift)
                        <tr>
                            <td class="py-3 font-semibold text-slate-800">{{ $shift->name }}</td>
                            <td class="py-3 tabular-nums">{{ substr($shift->start_time, 0, 5) }}</td>
                            <td class="py-3 tabular-nums">{{ substr($shift->end_time, 0, 5) }}</td>
                            <td class="py-3 tabular-nums">{{ $shift->late_tolerance_minutes }} menit</td>
                            <td class="py-3">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $shift->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $shift->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-3 text-right">
                                <form method="POST" action="{{ route('settings.shifts.destroy', $shift) }}" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" data-loading-text="..." class="text-rose-600 hover:text-rose-800 font-semibold">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
