<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\MenuItem;
use App\Models\StockMovementWaste;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class WasteController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            $query = StockMovementWaste::with(['menuItem', 'creator'])
                ->where('stock_movements_waste.type', 'waste')
                ->select('stock_movements_waste.*');

            if ($request->filled('reason')) {
                $query->where('waste_reason', $request->string('reason')->toString());
            }

            if ($request->filled('date')) {
                $query->whereDate('stock_movements_waste.created_at', $request->string('date')->toString());
            }

            return DataTables::eloquent($query)
                ->editColumn('created_at', fn (StockMovementWaste $w) => '<span class="tabular-nums text-slate-500">'.e($w->created_at->format('d/m/Y H:i')).'</span>')
                ->addColumn('menu_name', fn (StockMovementWaste $w) => '<span class="font-semibold text-slate-800">'.e($w->menuItem?->name ?? '-').'</span>')
                ->editColumn('waste_reason', fn (StockMovementWaste $w) => '<span class="inline-flex rounded-full bg-rose-50 px-2.5 py-0.5 text-[11px] font-semibold text-rose-700">'.e($w->wasteReasonLabel()).'</span>')
                ->editColumn('quantity_change', fn (StockMovementWaste $w) => '<span class="font-bold tabular-nums text-rose-600">'.abs((int) $w->quantity_change).' porsi</span>')
                ->editColumn('estimated_loss_amount', fn (StockMovementWaste $w) => '<span class="font-bold tabular-nums text-slate-800">Rp '.number_format((float) $w->estimated_loss_amount, 0, ',', '.').'</span>')
                ->addColumn('creator_name', fn (StockMovementWaste $w) => '<span class="text-slate-600">'.e($w->creator?->username ?? '-').'</span>')
                ->editColumn('notes', fn (StockMovementWaste $w) => '<span class="text-slate-500">'.e($w->notes ?? '-').'</span>')
                ->filterColumn('menu_name', function ($query, $keyword) {
                    $query->whereHas('menuItem', fn ($q) => $q->where('name', 'like', "%{$keyword}%"));
                })
                ->filterColumn('creator_name', function ($query, $keyword) {
                    $query->whereHas('creator', fn ($q) => $q->where('username', 'like', "%{$keyword}%"));
                })
                ->rawColumns(['created_at', 'menu_name', 'waste_reason', 'quantity_change', 'estimated_loss_amount', 'creator_name', 'notes'])
                ->toJson();
        }

        $totalLossAmount = StockMovementWaste::where('type', 'waste')->sum('estimated_loss_amount');
        $menuItems = MenuItem::where('type', 'single_portion')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('waste.index', compact('totalLossAmount', 'menuItems'));
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('waste.index', ['create' => 1]);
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
