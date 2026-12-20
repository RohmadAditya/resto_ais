<?php

namespace App\Http\Controllers;

use App\Models\PosTransaction;
use App\Services\PosService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class PosHistoryController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            $query = PosTransaction::with(['cashier', 'voider'])->select('pos_transactions.*');

            if ($request->filled('date')) {
                $query->whereDate('created_at', $request->string('date')->toString());
            }

            if ($request->filled('status')) {
                $query->where('status', $request->string('status')->toString());
            }

            $canVoid = in_array(Auth::user()->role, ['owner', 'supervisor'], true);

            return DataTables::eloquent($query)
                ->editColumn('transaction_code', fn (PosTransaction $tx) => '<span class="font-mono font-semibold text-slate-800">'.e($tx->transaction_code).'</span>')
                ->editColumn('created_at', fn (PosTransaction $tx) => '<span class="text-slate-500 tabular-nums">'.e($tx->created_at->format('d/m/Y H:i')).'</span>')
                ->addColumn('cashier_name', fn (PosTransaction $tx) => '<span class="text-slate-600">'.e($tx->cashier?->username ?? '-').'</span>')
                ->editColumn('payment_method_name_snapshot', fn (PosTransaction $tx) => '<span class="text-slate-600">'.e($tx->payment_method_name_snapshot).'</span>')
                ->editColumn('grand_total', fn (PosTransaction $tx) => '<span class="font-bold tabular-nums text-slate-800">Rp '.number_format((float) $tx->grand_total, 0, ',', '.').'</span>')
                ->editColumn('status', fn (PosTransaction $tx) => $tx->status === 'completed'
                    ? '<span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">Selesai</span>'
                    : '<span class="inline-flex rounded-full bg-rose-50 px-2.5 py-0.5 text-[11px] font-semibold text-rose-700" title="'.e($tx->void_reason ?? '').'">Void</span>')
                ->addColumn('action', function (PosTransaction $tx) use ($canVoid) {
                    $receiptPayload = e(json_encode([
                        'url' => route('pos.receipt', $tx),
                        'title' => 'Struk '.$tx->transaction_code,
                    ]));
                    $html = '<button type="button" data-open-receipt="'.$receiptPayload.'" class="inline-flex items-center rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 px-2.5 py-1 font-semibold cursor-pointer">Cetak Struk</button>';
                    if ($tx->status === 'completed' && $canVoid) {
                        $payload = e(json_encode([
                            'code' => $tx->transaction_code,
                            'url' => route('pos.void', $tx),
                        ]));
                        $html .= ' <button type="button" data-open-void="'.$payload.'" class="inline-flex items-center rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 px-2.5 py-1 font-semibold">Void</button>';
                    }

                    return '<div class="inline-flex items-center justify-end gap-1.5 whitespace-nowrap">'.$html.'</div>';
                })
                ->filterColumn('cashier_name', function ($query, $keyword) {
                    $query->whereHas('cashier', fn ($q) => $q->where('username', 'like', "%{$keyword}%"));
                })
                ->rawColumns(['transaction_code', 'created_at', 'cashier_name', 'payment_method_name_snapshot', 'grand_total', 'status', 'action'])
                ->toJson();
        }

        $todayNetOmzet = PosTransaction::whereDate('created_at', today())
            ->where('status', 'completed')
            ->sum('grand_total');

        return view('pos.history', compact('todayNetOmzet'));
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
