<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Purchase;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function index(Request $request): View
    {
        $query = Purchase::with(['supplier', 'creator']);

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('purchase_code', 'like', "%{$search}%")
                    ->orWhere('item_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->integer('supplier_id'));
        }

        $purchases = $query->latest('purchase_date')->latest('id')->paginate(12)->withQueryString();
        $suppliers = Supplier::orderBy('name')->get();

        return view('purchases.index', compact('purchases', 'suppliers'));
    }

    public function create(): View
    {
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();

        return view('purchases.create', compact('suppliers'));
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

    public function edit(Purchase $purchase): View
    {
        $suppliers = Supplier::orderBy('name')->get();

        return view('purchases.edit', compact('purchase', 'suppliers'));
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
