<?php

namespace App\Http\Controllers;

use App\Models\PosTransaction;
use App\Services\PosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PosHistoryController extends Controller
{
    public function index(Request $request): View
    {
        $query = PosTransaction::with(['cashier', 'voider', 'items']);

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where('transaction_code', 'like', "%{$search}%");
        }

        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->string('date')->toString());
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $transactions = $query->latest()->paginate(12)->withQueryString();

        $todayNetOmzet = PosTransaction::whereDate('created_at', today())
            ->where('status', 'completed')
            ->sum('grand_total');

        return view('pos.history', compact('transactions', 'todayNetOmzet'));
    }

    public function void(Request $request, PosTransaction $transaction, PosService $posService): RedirectResponse
    {
        $validated = $request->validate([
            'void_reason' => ['required', 'string', 'min:3', 'max:255'],
        ], [
            'void_reason.required' => 'Catatan alasan void wajib diisi.',
            'void_reason.min' => 'Alasan void minimal 3 karakter.',
        ]);

        $posService->voidTransaction($transaction, Auth::user(), $validated['void_reason']);

        return back()->with('success', "Transaksi {$transaction->transaction_code} berhasil di-Void dan stok porsi dikembalikan.");
    }
}
