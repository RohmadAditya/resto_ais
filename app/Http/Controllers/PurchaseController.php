<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Purchase;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class PurchaseController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            $query = Purchase::with(['supplier', 'creator'])->select('purchases.*');

            if ($request->filled('supplier_id')) {
                $query->where('supplier_id', $request->integer('supplier_id'));
            }

            return DataTables::eloquent($query)
                ->editColumn('purchase_code', fn (Purchase $p) => '<span class="font-mono text-slate-500">'.e($p->purchase_code).'</span>')
                ->editColumn('purchase_date', fn (Purchase $p) => '<span class="tabular-nums text-slate-600">'.e($p->purchase_date->format('d/m/Y')).'</span>')
                ->addColumn('supplier_name', fn (Purchase $p) => '<span class="font-semibold text-slate-800">'.e($p->supplier?->name ?? '-').'</span>')
                ->editColumn('item_name', fn (Purchase $p) => '<span class="text-slate-700">'.e($p->item_name).'</span>')
                ->editColumn('quantity', fn (Purchase $p) => '<span class="tabular-nums">'.number_format((float) $p->quantity, 2, ',', '.').' '.e($p->unit).'</span>')
                ->editColumn('total_cost', fn (Purchase $p) => '<span class="font-bold tabular-nums text-slate-800">Rp '.number_format((float) $p->total_cost, 0, ',', '.').'</span>')
                ->editColumn('status', fn () => '<span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">Lunas</span>')
                ->addColumn('action', function (Purchase $p) {
                    $payload = [
                        'title' => 'Edit Pembelian: '.$p->purchase_code,
                        'action' => route('purchases.update', $p),
                        'deleteAction' => route('purchases.destroy', $p),
                        'data' => [
                            'supplier_id' => (string) $p->supplier_id,
                            'purchase_date' => $p->purchase_date->format('Y-m-d'),
                            'item_name' => $p->item_name,
                            'quantity' => (float) $p->quantity,
                            'unit' => $p->unit,
                            'total_cost' => (int) $p->total_cost,
                            'notes' => $p->notes ?? '',
                        ],
                    ];

                    return '<button type="button" data-open-edit="'.e(json_encode($payload)).'" class="inline-flex items-center rounded-lg bg-amber-50 hover:bg-amber-100 text-[#5D3A1A] px-3 py-1.5 font-semibold transition-colors cursor-pointer">Edit</button>';
                })
                ->filterColumn('supplier_name', function ($query, $keyword) {
                    $query->whereHas('supplier', fn ($q) => $q->where('name', 'like', "%{$keyword}%"));
                })
                ->rawColumns(['purchase_code', 'purchase_date', 'supplier_name', 'item_name', 'quantity', 'total_cost', 'status', 'action'])
                ->toJson();
        }

        $suppliers = Supplier::orderBy('name')->get();
        $activeSuppliers = Supplier::where('is_active', true)->orderBy('name')->get();

        $initialEdit = null;
        if ($request->filled('edit')) {
            $p = Purchase::find($request->integer('edit'));
            if ($p) {
                $initialEdit = [
                    'title' => 'Edit Pembelian: '.$p->purchase_code,
                    'action' => route('purchases.update', $p),
                    'deleteAction' => route('purchases.destroy', $p),
                    'data' => [
                        'supplier_id' => (string) $p->supplier_id,
                        'purchase_date' => $p->purchase_date->format('Y-m-d'),
                        'item_name' => $p->item_name,
                        'quantity' => (float) $p->quantity,
                        'unit' => $p->unit,
                        'total_cost' => (int) $p->total_cost,
                        'notes' => $p->notes ?? '',
                    ],
                ];
            }
        }

        return view('purchases.index', compact('suppliers', 'activeSuppliers', 'initialEdit'));
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('purchases.index', ['create' => 1]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'purchase_date' => ['required', 'date'],
            'item_name' => ['required', 'string', 'max:150'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit' => ['required', 'string', 'max:40'],
            'total_cost' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $purchase = Purchase::create([
            'purchase_code' => 'PO-'.now()->format('Ymd').'-'.strtoupper(Str::random(5)),
            'supplier_id' => $validated['supplier_id'],
            'purchase_date' => $validated['purchase_date'],
            'item_name' => $validated['item_name'],
            'quantity' => $validated['quantity'],
            'unit' => $validated['unit'],
            'total_cost' => $validated['total_cost'],
            'notes' => $validated['notes'] ?? null,
            'status' => 'paid',
            'created_by' => Auth::id(),
        ]);

        AuditLog::record('create_purchase', $purchase, null, $purchase->toArray());

        return redirect()->route('purchases.index')->with('success', 'Pembelian barang datang (Lunas) berhasil dicatat.');
    }

    public function edit(Purchase $purchase): RedirectResponse
    {
        return redirect()->route('purchases.index', ['edit' => $purchase->id]);
    }

    public function update(Request $request, Purchase $purchase): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'purchase_date' => ['required', 'date'],
            'item_name' => ['required', 'string', 'max:150'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit' => ['required', 'string', 'max:40'],
            'total_cost' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $old = $purchase->toArray();
        $purchase->update($validated);
        AuditLog::record('update_purchase', $purchase, $old, $purchase->fresh()->toArray());

        return redirect()->route('purchases.index')->with('success', 'Data pembelian berhasil diperbarui.');
    }

    public function destroy(Purchase $purchase): RedirectResponse
    {
        $old = $purchase->toArray();
        $purchase->delete();
        AuditLog::record('delete_purchase', $purchase, $old, null);

        return redirect()->route('purchases.index')->with('success', 'Data pembelian berhasil dihapus (Soft Delete).');
    }
}
