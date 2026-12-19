<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\StockMovementWaste;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PortionStockController extends Controller
{
    public function index(Request $request): View
    {
        $query = MenuItem::with('category')
            ->where('type', 'single_portion')
            ->where('is_active', true);

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        if ($request->boolean('low_only')) {
            $query->whereColumn('stock_qty', '<=', 'low_stock_threshold');
        }

        $items = $query->orderBy('stock_qty')->orderBy('name')->paginate(12)->withQueryString();
        $categories = MenuCategory::where('is_active', true)->orderBy('sort_order')->get();
        $recentMovements = StockMovementWaste::with(['menuItem', 'creator'])
            ->latest()
            ->limit(10)
            ->get();

        return view('stok_porsi.index', compact('items', 'categories', 'recentMovements'));
    }

    public function adjust(Request $request, MenuItem $menu): RedirectResponse
    {
        if ($menu->type !== 'single_portion') {
            return back()->withErrors(['stock' => 'Stok porsi hanya berlaku untuk item Prasmanan (Porsi Tunggal).']);
        }

        $validated = $request->validate([
            'action_type' => ['required', 'in:restock,adjustment'],
            'quantity' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($menu, $validated) {
            /** @var MenuItem $locked */
            $locked = MenuItem::where('id', $menu->id)->lockForUpdate()->firstOrFail();
            $before = (int) $locked->stock_qty;

            if ($validated['action_type'] === 'restock') {
                if ((int) $validated['quantity'] <= 0) {
                    throw ValidationException::withMessages(['quantity' => 'Jumlah restock harus minimal 1 porsi.']);
                }
                $after = $before + (int) $validated['quantity'];
                $change = (int) $validated['quantity'];
            } else {
                $after = (int) $validated['quantity'];
                $change = $after - $before;
            }

            $locked->update(['stock_qty' => $after]);

            StockMovementWaste::create([
                'menu_item_id' => $locked->id,
                'type' => $validated['action_type'],
                'quantity_change' => $change,
                'stock_before' => $before,
                'stock_after' => $after,
                'notes' => $validated['notes'] ?? ($validated['action_type'] === 'restock' ? 'Restock olahan dapur' : 'Koreksi fisik stok'),
                'created_by' => Auth::id(),
            ]);

            AuditLog::record('adjust_portion_stock', $locked, ['stock_qty' => $before], ['stock_qty' => $after]);
        });

        return back()->with('success', "Stok porsi '{$menu->name}' berhasil diperbarui.");
    }
}
