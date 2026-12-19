<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\MenuItem;
use App\Models\StockMovementWaste;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WasteController extends Controller
{
    public function index(Request $request): View
    {
        $query = StockMovementWaste::with(['menuItem', 'creator'])
            ->where('type', 'waste');

        if ($request->filled('reason')) {
            $query->where('waste_reason', $request->string('reason')->toString());
        }

        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->string('date')->toString());
        }

        $wastes = $query->latest()->paginate(12)->withQueryString();
        $totalLossAmount = StockMovementWaste::where('type', 'waste')->sum('estimated_loss_amount');

        return view('waste.index', compact('wastes', 'totalLossAmount'));
    }

    public function create(): View
    {
        $menuItems = MenuItem::where('type', 'single_portion')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('waste.create', compact('menuItems'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'menu_item_id' => ['required', 'exists:menu_items,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'waste_reason' => ['required', Rule::in(array_keys(StockMovementWaste::WASTE_REASONS))],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($validated) {
            /** @var MenuItem $menu */
            $menu = MenuItem::where('id', $validated['menu_item_id'])->lockForUpdate()->firstOrFail();

            if ($menu->type !== 'single_portion') {
                throw ValidationException::withMessages(['menu_item_id' => 'Pencatatan waste hanya berlaku untuk item Prasmanan (Porsi Tunggal).']);
            }

            $qty = (int) $validated['quantity'];
            if ($menu->stock_qty < $qty) {
                throw ValidationException::withMessages([
                    'quantity' => "Stok '{$menu->name}' hanya tersisa {$menu->stock_qty} porsi.",
                ]);
            }

            $before = (int) $menu->stock_qty;
            $after = $before - $qty;
            $unitSellingPrice = (float) $menu->selling_price;
            $estimatedLoss = $qty * $unitSellingPrice;

            $menu->update(['stock_qty' => $after]);

            $waste = StockMovementWaste::create([
                'menu_item_id' => $menu->id,
                'type' => 'waste',
                'quantity_change' => -$qty,
                'stock_before' => $before,
                'stock_after' => $after,
                'waste_reason' => $validated['waste_reason'],
                'unit_selling_price_snapshot' => $unitSellingPrice,
                'estimated_loss_amount' => $estimatedLoss,
                'notes' => $validated['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            AuditLog::record('create_waste', $waste, null, $waste->toArray());
        });

        return redirect()->route('waste.index')->with('success', 'Pencatatan waste berhasil disimpan dan stok porsi dikurangi.');
    }
}
