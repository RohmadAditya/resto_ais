<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\RestaurantSetting;
use App\Models\WorkShift;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RestaurantSettingController extends Controller
{
    public function edit(): View
    {
        $setting = RestaurantSetting::current();
        $shifts = WorkShift::orderBy('start_time')->get();

        return view('settings.resto', compact('setting', 'shifts'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'restaurant_name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'receipt_footer' => ['nullable', 'string', 'max:255'],
            'receipt_paper_width' => ['required', 'in:58mm,80mm'],
            'pb1_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'pb1_enabled' => ['nullable', 'boolean'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'geofence_radius_meters' => ['required', 'integer', 'min:10', 'max:5000'],
            'reservation_categories_text' => ['nullable', 'string'],
        ]);

        $setting = RestaurantSetting::current();
        $old = $setting->toArray();

        $categories = array_values(array_filter(array_map(
            'trim',
            explode(',', $validated['reservation_categories_text'] ?? '')
        )));

        $setting->update([
            'restaurant_name' => $validated['restaurant_name'],
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'receipt_footer' => $validated['receipt_footer'] ?? null,
            'receipt_paper_width' => $validated['receipt_paper_width'],
            'pb1_rate' => $validated['pb1_rate'],
            'pb1_enabled' => $request->boolean('pb1_enabled'),
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'geofence_radius_meters' => $validated['geofence_radius_meters'],
            'reservation_categories' => $categories ?: ['Wedding', 'Arisan', 'Corporate Meeting', 'Syukuran', 'Ulang Tahun'],
        ]);

        AuditLog::record('update_restaurant_settings', $setting, $old, $setting->fresh()->toArray());

        return back()->with('success', 'Pengaturan Resto berhasil disimpan.');
    }

    public function storeShift(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('work_shifts', 'name')],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'late_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:180'],
        ], [
            'name.unique' => 'Nama shift sudah terdaftar.',
        ]);

        $shift = WorkShift::create([
            'name' => $validated['name'],
            'start_time' => $validated['start_time'].':00',
            'end_time' => $validated['end_time'].':00',
            'late_tolerance_minutes' => $validated['late_tolerance_minutes'],
            'is_active' => true,
        ]);

        AuditLog::record('create_work_shift', $shift, null, $shift->toArray());

        return back()->with('success', 'Shift kerja baru berhasil ditambahkan.');
    }

    public function updateShift(Request $request, WorkShift $shift): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('work_shifts', 'name')->ignore($shift->id)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'late_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:180'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $willBeActive = $request->boolean('is_active');
        if ($shift->is_active && ! $willBeActive) {
            $otherActive = WorkShift::where('id', '!=', $shift->id)->where('is_active', true)->count();
            if ($otherActive === 0) {
                return back()->withErrors(['shift' => 'Minimal 1 shift kerja harus tetap aktif.']);
            }
        }

        $old = $shift->toArray();
        $shift->update([
            'name' => $validated['name'],
            'start_time' => $validated['start_time'].':00',
            'end_time' => $validated['end_time'].':00',
            'late_tolerance_minutes' => $validated['late_tolerance_minutes'],
            'is_active' => $willBeActive,
        ]);

        AuditLog::record('update_work_shift', $shift, $old, $shift->fresh()->toArray());

        return back()->with('success', "Shift {$shift->name} berhasil diperbarui.");
    }

    public function destroyShift(WorkShift $shift): RedirectResponse
    {
        if ($shift->is_active) {
            $otherActive = WorkShift::where('id', '!=', $shift->id)->where('is_active', true)->count();
            if ($otherActive === 0) {
                return back()->withErrors(['shift' => 'Tidak dapat menghapus shift aktif terakhir.']);
            }
        }

        $old = $shift->toArray();
        $shift->delete();
        AuditLog::record('delete_work_shift', $shift, $old, null);

        return back()->with('success', 'Shift kerja berhasil dihapus.');
    }
}
