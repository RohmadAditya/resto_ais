<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Purchase;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class PurchaseController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            $query = Purchase::with(['supplier', 'creator', 'items'])->select('purchases.*');

            if ($request->filled('supplier_id')) {
                $query->where('supplier_id', $request->integer('supplier_id'));
            }

            return DataTables::eloquent($query)
                ->editColumn('purchase_code', fn (Purchase $p) => '<span class="font-mono text-slate-500">'.e($p->purchase_code).'</span>')
                ->editColumn('purchase_date', fn (Purchase $p) => '<span class="tabular-nums text-slate-600">'.e($p->purchase_date->format('d/m/Y')).'</span>')
                ->addColumn('supplier_name', fn (Purchase $p) => '<span class="font-semibold text-slate-800">'.e($p->supplier?->nama_supplier ?? '-').'</span>')
                ->addColumn('items_summary', function (Purchase $p) {
                    if ($p->items->isEmpty()) {
                        return '<span class="text-slate-400">-</span>';
                    }

                    $lines = $p->items->take(3)->map(function ($item) {
                        $qty = rtrim(rtrim(number_format((float) $item->quantity, 2, ',', '.'), '0'), ',');

                        return '<div class="text-slate-700 leading-snug">'.e($item->item_name).' <span class="text-slate-400 tabular-nums">('.e($qty.' '.$item->unit).')</span></div>';
                    })->implode('');

                    $extra = $p->items->count() - 3;
                    if ($extra > 0) {
                        $lines .= '<div class="text-[11px] font-medium text-[#5D3A1A] mt-0.5">+'.$extra.' barang lainnya</div>';
                    }

                    return $lines;
                })
                ->editColumn('total_cost', fn (Purchase $p) => '<span class="font-bold tabular-nums text-slate-800">Rp '.number_format((float) $p->total_cost, 0, ',', '.').'</span>')
                ->editColumn('status', fn () => '<span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">Lunas</span>')
                ->addColumn('action', function (Purchase $p) {
                    $payload = [
                        'title' => 'Edit Nota: '.$p->purchase_code,
                        'action' => route('purchases.update', $p),
                        'deleteAction' => route('purchases.destroy', $p),
                        'data' => [
                            'supplier_id' => (string) $p->supplier_id,
                            'purchase_date' => $p->purchase_date->format('Y-m-d'),
                            'notes' => $p->notes ?? '',
                            'items' => $p->items->map(fn ($item) => [
                                'item_name' => $item->item_name,
                                'quantity' => (float) $item->quantity,
                                'unit' => $item->unit,
                                'total_cost' => (float) $item->total_cost,
                            ])->values()->all(),
                        ],
                    ];

                    return '<button type="button" data-open-edit="'.e(json_encode($payload)).'" class="inline-flex items-center rounded-lg bg-amber-50 hover:bg-amber-100 text-[#5D3A1A] px-3 py-1.5 font-semibold transition-colors cursor-pointer">Edit</button>';
                })
                ->filterColumn('supplier_name', function ($query, $keyword) {
                    $query->whereHas('supplier', fn ($q) => $q->where('name', 'like', "%{$keyword}%"));
                })
                ->filterColumn('items_summary', function ($query, $keyword) {
                    $query->whereHas('items', fn ($q) => $q->where('item_name', 'like', "%{$keyword}%"));
                })
                ->rawColumns(['purchase_code', 'purchase_date', 'supplier_name', 'items_summary', 'total_cost', 'status', 'action'])
                ->toJson();
        }

        $suppliers = Supplier::orderBy('nama_supplier')->get();
        $activeSuppliers = Supplier::where('status_aktif', true)->orderBy('nama_supplier')->get();

        $initialEdit = null;
        if ($request->filled('edit')) {
            $p = Purchase::with('items')->find($request->integer('edit'));
            if ($p) {
                $initialEdit = [
                    'title' => 'Edit Nota: '.$p->purchase_code,
                    'action' => route('purchases.update', $p),
                    'deleteAction' => route('purchases.destroy', $p),
                    'data' => [
                        'supplier_id' => (string) $p->supplier_id,
                        'purchase_date' => $p->purchase_date->format('Y-m-d'),
                        'notes' => $p->notes ?? '',
                        'items' => $p->items->map(fn ($item) => [
                            'item_name' => $item->item_name,
                            'quantity' => (float) $item->quantity,
                            'unit' => $item->unit,
                            'total_cost' => (float) $item->total_cost,
                        ])->values()->all(),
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
            'supplier_id' => ['required', 'exists:supplier,id'],
            'purchase_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_name' => ['required', 'string', 'max:150'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit' => ['required', 'string', 'max:40'],
            'items.*.total_cost' => ['required', 'numeric', 'min:0'],
        ]);

        $items = array_values($validated['items']);
        $grandTotal = collect($items)->sum(fn ($item) => (float) $item['total_cost']);

        $purchase = DB::transaction(function () use ($validated, $items, $grandTotal) {
            $purchase = Purchase::create([
                'purchase_code' => 'PO-'.now()->format('Ymd').'-'.strtoupper(Str::random(5)),
                'supplier_id' => $validated['supplier_id'],
                'purchase_date' => $validated['purchase_date'],
                'total_cost' => $grandTotal,
                'notes' => $validated['notes'] ?? null,
                'status' => 'paid',
                'created_by' => Auth::id(),
            ]);

            $purchase->items()->createMany($items);

            AuditLog::record('create_purchase', $purchase, null, $purchase->load('items')->toArray());

            app(\App\Services\AccountingService::class)->postPurchase($purchase);

            return $purchase;
        });

        $count = count($items);

        return redirect()->route('purchases.index')
            ->with('success', "Nota barang datang {$purchase->purchase_code} ({$count} barang) berhasil dicatat (Lunas).");
    }

    public function edit(Purchase $purchase): RedirectResponse
    {
        return redirect()->route('purchases.index', ['edit' => $purchase->id]);
    }

    public function update(Request $request, Purchase $purchase): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'exists:supplier,id'],
            'purchase_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_name' => ['required', 'string', 'max:150'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit' => ['required', 'string', 'max:40'],
            'items.*.total_cost' => ['required', 'numeric', 'min:0'],
        ]);

        $items = array_values($validated['items']);
        $grandTotal = collect($items)->sum(fn ($item) => (float) $item['total_cost']);

        DB::transaction(function () use ($purchase, $validated, $items, $grandTotal) {
            $old = $purchase->load('items')->toArray();

            $purchase->update([
                'supplier_id' => $validated['supplier_id'],
                'purchase_date' => $validated['purchase_date'],
                'total_cost' => $grandTotal,
                'notes' => $validated['notes'] ?? null,
            ]);

            $purchase->items()->delete();
            $purchase->items()->createMany($items);

            AuditLog::record('update_purchase', $purchase, $old, $purchase->fresh('items')->toArray());
        });

        return redirect()->route('purchases.index')->with('success', 'Nota pembelian berhasil diperbarui.');
    }

    public function destroy(Purchase $purchase): RedirectResponse
    {
        $old = $purchase->load('items')->toArray();
        $purchase->delete();
        AuditLog::record('delete_purchase', $purchase, $old, null);

        return redirect()->route('purchases.index')->with('success', 'Nota pembelian berhasil dihapus (Soft Delete).');
    }
}
