<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\PayrollRecord;
use App\Models\RestaurantSetting;
use App\Models\User;
use App\Models\WorkShift;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseFourTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_geofence_validation_and_duplicate_shift_clock_in_guard(): void
    {
        Storage::fake('public');

        $setting = RestaurantSetting::current();
        $setting->update([
            'latitude' => -6.2000000,
            'longitude' => 106.8166660,
            'geofence_radius_meters' => 100,
        ]);

        $kasir = User::where('username', 'kasir')->firstOrFail();
        $shift = WorkShift::firstOrFail();
        $fakeSelfie = 'data:image/jpeg;base64,'.base64_encode('fake-image-bytes');

        // Outside geofence (> 100m) rejected
        $this->actingAs($kasir)->post('/absensi/clock-in', [
            'shift_id' => $shift->id,
            'latitude' => -6.2500000,
            'longitude' => 106.8166660,
            'selfie_base64' => $fakeSelfie,
        ])->assertSessionHasErrors('location');

        // Inside geofence succeeds
        $this->actingAs($kasir)->post('/absensi/clock-in', [
            'shift_id' => $shift->id,
            'latitude' => -6.2000500,
            'longitude' => 106.8166660,
            'selfie_base64' => $fakeSelfie,
        ])->assertRedirect();

        $this->assertDatabaseCount('attendances', 1);

        // Duplicate Clock-In on same shift & date rejected
        $this->actingAs($kasir)->post('/absensi/clock-in', [
            'shift_id' => $shift->id,
            'latitude' => -6.2000500,
            'longitude' => 106.8166660,
            'selfie_base64' => $fakeSelfie,
        ])->assertSessionHasErrors('shift_id');

        $attendance = Attendance::firstOrFail();
        $this->actingAs($kasir)->post("/absensi/{$attendance->id}/clock-out")->assertRedirect();
        $this->assertNotNull($attendance->fresh()->clock_out_at);
    }

    public function test_manual_overtime_approval_and_payroll_generation_with_finalization(): void
    {
        Storage::fake('public');

        $owner = User::where('username', 'owner')->firstOrFail();
        $spv = User::where('username', 'spv')->firstOrFail();
        $kasir = User::where('username', 'kasir')->firstOrFail(); // base_salary 2,600,000
        $shift = WorkShift::firstOrFail();

        $attendance = Attendance::create([
            'employee_id' => $kasir->id,
            'attendance_date' => now()->format('Y-m-d'),
            'shift_id' => $shift->id,
            'shift_name_snapshot' => $shift->name,
            'shift_start_snapshot' => $shift->start_time,
            'shift_end_snapshot' => $shift->end_time,
            'clock_in_at' => now()->subHours(9),
            'clock_out_at' => now(),
            'work_duration_minutes' => 540,
            'status' => 'on_time',
        ]);

        // Supervisor approves 2.5 hours manual overtime
        $this->actingAs($spv)->put("/rekap-kehadiran/{$attendance->id}", [
            'shift_id' => $shift->id,
            'status' => 'on_time',
            'approved_overtime_hours' => 2.5,
            'overtime_notes' => 'Bantu tutup resto',
        ])->assertRedirect();

        $this->assertEquals(2.5, (float) $attendance->fresh()->approved_overtime_hours);

        // Supervisor forbidden from Payroll
        $this->actingAs($spv)->get('/payroll')->assertForbidden();

        // Owner generates payroll for current month
        $month = now()->month;
        $year = now()->year;
        $this->actingAs($owner)->post('/payroll/generate', [
            'month' => $month,
            'year' => $year,
        ])->assertRedirect();

        $record = PayrollRecord::where('employee_id', $kasir->id)
            ->where('period_month', $month)
            ->where('period_year', $year)
            ->firstOrFail();

        // Base 2,600,000 + Makan 20,000 + Transport 15,000 + Lembur (2.5 * 25,000 = 62,500) = 2,697,500
        $this->assertEquals(2697500, (float) $record->net_salary);

        // Finalize & view Payslip
        $this->actingAs($owner)->post("/payroll/{$record->id}/finalize")->assertRedirect();
        $this->assertEquals('final', $record->fresh()->status);
        $this->actingAs($owner)->get("/payroll/{$record->id}/slip")->assertOk()->assertSee('Slip Gaji Karyawan');
    }
}
