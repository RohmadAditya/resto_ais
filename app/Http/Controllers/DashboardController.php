<?php

namespace App\Http\Controllers;

use App\Models\MenuItem;
use App\Models\PaymentMethod;
use App\Models\RestaurantSetting;
use App\Models\Supplier;
use App\Models\User;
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
        $activeSuppliersCount = Supplier::where('is_active', true)->count();
        $setting = RestaurantSetting::current();

        // Data seri grafik tren pendapatan kasir (disiapkan untuk integrasi data POS Fase 2)
        $chartLabels = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $chartValues = [1850000, 2420000, 3150000, 2100000, 2980000, 2650000, 1740000];

        return view('dashboard.index', [
            'setting' => $setting,
            'lowStockItems' => $lowStockItems,
            'totalLowStockCount' => $totalLowStockCount,
            'activeMenuCount' => $activeMenuCount,
            'activeStaffCount' => $activeStaffCount,
            'activePaymentMethods' => $activePaymentMethods,
            'activeSuppliersCount' => $activeSuppliersCount,
            'chartLabels' => $chartLabels,
            'chartValues' => $chartValues,
        ]);
    }
}
