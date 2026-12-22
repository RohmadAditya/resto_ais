@extends('layouts.app')

@section('title', 'Pengaturan Resto')
@section('breadcrumb', 'Pengaturan / Pengaturan Resto')

@section('content')
<div class="w-full space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Pengaturan Resto</h1>
        <p class="text-sm text-slate-500 mt-0.5">Identitas struk thermal, tarif pajak PB1, dan parameter geofencing.</p>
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
                        <input type="text" name="nama_perusahaan" value="{{ old('nama_perusahaan', $setting->nama_perusahaan) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Telepon Gerai</label>
                        <input type="text" name="no_telp_perusahaan" value="{{ old('no_telp_perusahaan', $setting->no_telp_perusahaan) }}" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Gerai</label>
                        <textarea name="alamat_perusahaan" rows="2" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">{{ old('alamat_perusahaan', $setting->alamat_perusahaan) }}</textarea>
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
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Username Wi-Fi</label>
                        <input type="text" name="wifi_username" value="{{ old('wifi_username', $setting->wifi_username) }}" placeholder="Misal: BuAis-Guest" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Password Wi-Fi</label>
                        <input type="text" name="wifi_password" value="{{ old('wifi_password', $setting->wifi_password) }}" placeholder="Misal: kopibuais123" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-[#5D3A1A] focus:outline-none">
                    </div>
                </div>
            </div>

            <div class="pt-5 border-t border-slate-100">
                <h2 class="text-sm font-bold text-slate-900 mb-3">2. Konfigurasi Fiskal (PB1)</h2>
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
</div>
@endsection
