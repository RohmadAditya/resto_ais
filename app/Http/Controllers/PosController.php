<?php

namespace App\Http\Controllers;

use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\PaymentMethod;
use App\Models\PosTransaction;
use App\Models\RestaurantSetting;
use App\Services\PosService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PosController extends Controller
{
    public function index(): View
    {
        $categories = MenuCategory::where('is_active', true)->orderBy('sort_order')->get();
        $menuItems = MenuItem::with('category')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
        $paymentMethods = PaymentMethod::where('is_active', true)->orderBy('sort_order')->get();
        $setting = RestaurantSetting::current();

        return view('pos.index', [
            'categories' => $categories,
            'menuItems' => $menuItems,
            'paymentMethods' => $paymentMethods,
            'setting' => $setting,
            'pb1Enabled' => (bool) $setting->pb1_enabled,
            'pb1Rate' => $setting->pb1_enabled ? (float) $setting->pb1_rate : 0.0,
        ]);
    }

    /**
     * Endpoint ringan untuk Live Stock Sync di layar POS (< 2 detik).
     */
    public function stockSync(): JsonResponse
    {
        $items = MenuItem::where('is_active', true)
            ->get(['id', 'type', 'selling_price', 'stock_qty', 'low_stock_threshold']);

        return response()->json([
            'timestamp' => now()->toIso8601String(),
            'items' => $items->mapWithKeys(fn (MenuItem $item) => [
                $item->id => [
                    'type' => $item->type,
                    'selling_price' => (float) $item->selling_price,
                    'stock_qty' => (int) $item->stock_qty,
                    'low_stock_threshold' => (int) $item->low_stock_threshold,
                ],
            ]),
        ]);
    }

    public function checkout(Request $request, PosService $posService): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['required', 'integer', 'exists:menu_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
            'cash_received' => ['nullable', 'numeric', 'min:0'],
            'payment_reference' => ['nullable', 'string', 'max:120'],
        ]);

        $transaction = $posService->checkout(
            Auth::user(),
            $validated['items'],
            (int) $validated['payment_method_id'],
            isset($validated['cash_received']) ? (float) $validated['cash_received'] : null,
            $validated['payment_reference'] ?? null
        );

        return response()->json([
            'message' => 'Transaksi POS berhasil disimpan.',
            'transaction_id' => $transaction->id,
            'transaction_code' => $transaction->transaction_code,
            'receipt_url' => route('pos.receipt', $transaction),
        ]);
    }

    public function receipt(PosTransaction $transaction): View
    {
        $transaction->load(['items', 'cashier', 'paymentMethod']);
        $setting = RestaurantSetting::current();

        return view('pos.receipt', compact('transaction', 'setting'));
    }
}
