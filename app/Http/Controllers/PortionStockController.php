<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\StockMovementWaste;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class PortionStockController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            $query = MenuItem::with('category')
                ->where('type', 'single_portion')
                ->where('is_active', true)
                ->select('menu_items.*');

            if ($request->filled('category_id')) {
                $query->where('category_id', $request->integer('category_id'));
            }

            if ($request->boolean('low_only')) {
                $query->whereColumn('stock_qty', '<=', 'low_stock_threshold');
            }

            return DataTables::eloquent($query)
                ->editColumn('code', fn (MenuItem $m) => '<span class="font-mono text-slate-500">'.e($m->code).'</span>')
                ->editColumn('name', fn (MenuItem $m) => '<span class="font-semibold text-slate-800">'.e($m->name).'</span>')
                ->addColumn('category_name', fn (MenuItem $m) => '<span class="text-slate-600">'.e($m->category?->name ?? '-').'</span>')
                ->editColumn('stock_qty', fn (MenuItem $m) => '<span class="font-bold tabular-nums text-slate-900">'.e($m->stock_qty).' porsi</span>')
                ->editColumn('low_stock_threshold', fn (MenuItem $m) => '<span class="tabular-nums text-slate-500">'.e($m->low_stock_threshold).'</span>')
                ->addColumn('stock_status', function (MenuItem $m) {
                    if ($m->stock_qty <= 0) {
                        return '<span class="inline-flex rounded-full bg-rose-50 px-2.5 py-0.5 text-[11px] font-semibold text-rose-700">Habis</span>';
                    }
                    if ($m->isLowStock()) {
                        return '<span class="inline-flex rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700">Menipis</span>';
                    }

                    return '<span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">Tersedia</span>';
                })
                ->addColumn('action', function (MenuItem $m) {
                    $restockPayload = e(json_encode([
                        'name' => $m->name,
                        'stock' => (int) $m->stock_qty,
                        'actionType' => 'restock',
                        'url' => route('stok-porsi.adjust', $m),
                    ]));
                    $adjustPayload = e(json_encode([
                        'name' => $m->name,
                        'stock' => (int) $m->stock_qty,
                        'actionType' => 'adjustment',
                        'url' => route('stok-porsi.adjust', $m),
                    ]));

                    return '<div class="inline-flex items-center justify-end gap-1 whitespace-nowrap">'
                        .'<button type="button" data-open-stock="'.$restockPayload.'" class="inline-flex items-center rounded-lg bg-[#5D3A1A] hover:bg-[#442911] text-white px-3 py-1.5 font-semibold">+ Restock</button>'
                        .'<button type="button" data-open-stock="'.$adjustPayload.'" class="inline-flex items-center rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 px-3 py-1.5 font-semibold">Koreksi</button>'
                        .'</div>';
                })
                ->filterColumn('category_name', function ($query, $keyword) {
                    $query->whereHas('category', fn ($q) => $q->where('name', 'like', "%{$keyword}%"));
                })
                ->rawColumns(['code', 'name', 'category_name', 'stock_qty', 'low_stock_threshold', 'stock_status', 'action'])
                ->toJson();
        }

        $categories = MenuCategory::where('is_active', true)->orderBy('sort_order')->get();
        $recentMovements = StockMovementWaste::with(['menuItem', 'creator'])
            ->latest()
            ->limit(10)
            ->get();

        return view('stok_porsi.index', compact('categories', 'recentMovements'));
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
