<?php

namespace App\Http\Controllers;

use App\Models\MenuItem;
use App\Models\PaymentMethod;
use App\Models\PosTransaction;
use App\Models\Reservation;
use App\Models\RestaurantSetting;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $lowStockItems = MenuItem::with('category')
            ->where('type', 'single_portion')
            ->where('is_active', true)
            ->whereColumn('stock_qty', '<=', 'low_stock_threshold')
            ->orderBy('stock_qty')
            ->limit(6)
            ->get();

        $totalLowStockCount = MenuItem::where('type', 'single_portion')
            ->where('is_active', true)
            ->whereColumn('stock_qty', '<=', 'low_stock_threshold')
            ->count();

        $activeMenuCount = MenuItem::where('is_active', true)->count();
        $activeStaffCount = User::where('is_active', true)->count();
        $activePaymentMethods = PaymentMethod::where('is_active', true)->orderBy('sort_order')->get();
        $activeSuppliersCount = Supplier::where('status_aktif', true)->count();
        $setting = RestaurantSetting::current();

        $todayPosOmzet = (float) PosTransaction::whereDate('created_at', today())
            ->where('status', 'completed')
            ->sum('grand_total');

        $todayPosCount = PosTransaction::whereDate('created_at', today())
            ->where('status', 'completed')
            ->count();

        // Grafik tren pendapatan kasir 7 hari terakhir (riil dari MySQL)
        $chartLabels = [];
        $chartValues = [];
        $sevenDayTotal = 0;

        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $dayTotal = (float) PosTransaction::whereDate('created_at', $date)
                ->where('status', 'completed')
                ->sum('grand_total');
            $chartLabels[] = $date->translatedFormat('D');
            $chartValues[] = $dayTotal;
            $sevenDayTotal += $dayTotal;
        }

        // Jadwal Reservasi 7 hari ke depan (riil dari MySQL)
        $upcomingReservations = Reservation::with('payments')
            ->whereBetween('event_date', [today(), today()->addDays(6)])
            ->where('status', '!=', 'cancelled')
            ->orderBy('event_date')
            ->get();

        $upcomingEventDates = $upcomingReservations
            ->map(fn (Reservation $r) => $r->event_date->format('Y-m-d'))
            ->unique()
            ->values()
            ->all();

        $totalReservationReceivable = (float) Reservation::with('payments')
            ->where('status', '!=', 'cancelled')
            ->get()
            ->sum(fn (Reservation $r) => $r->remainingBalance());

        $todayPresentCount = \App\Models\Attendance::whereDate('attendance_date', today())
            ->whereIn('status', ['on_time', 'late'])
            ->distinct('employee_id')
            ->count('employee_id');

        $todayAttendanceRate = $activeStaffCount > 0
            ? min(100, round(($todayPresentCount / $activeStaffCount) * 100))
            : 0;

        return view('dashboard.index', [
            'setting' => $setting,
            'lowStockItems' => $lowStockItems,
            'totalLowStockCount' => $totalLowStockCount,
            'activeMenuCount' => $activeMenuCount,
            'activeStaffCount' => $activeStaffCount,
            'activePaymentMethods' => $activePaymentMethods,
            'activeSuppliersCount' => $activeSuppliersCount,
            'todayPosOmzet' => $todayPosOmzet,
            'todayPosCount' => $todayPosCount,
            'sevenDayTotal' => $sevenDayTotal,
            'chartLabels' => $chartLabels,
            'chartValues' => $chartValues,
            'upcomingReservationsCount' => $upcomingReservations->count(),
            'upcomingEventDates' => $upcomingEventDates,
            'totalReservationReceivable' => $totalReservationReceivable,
            'todayAttendanceRate' => $todayAttendanceRate,
            'todayPresentCount' => $todayPresentCount,
        ]);
    }
}
