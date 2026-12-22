<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Coa;
use App\Models\JurnalUmum;
use App\Models\KasbankPembayaran;
use App\Models\KasbankPenerimaan;
use App\Models\TipeCoa;
use App\Services\AccountingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountingController extends Controller
{
    public function coaIndex(Request $request): View
    {
        $query = Coa::with(['tipeCoa', 'parent'])->orderBy('kode');

        if ($request->filled('tipe_coa_id')) {
            $query->where('tipe_coa_id', $request->integer('tipe_coa_id'));
        }

        if ($request->filled('q')) {
            $q = $request->string('q')->toString();
            $query->where(function ($sub) use ($q) {
                $sub->where('kode', 'like', "%{$q}%")
                    ->orWhere('nama', 'like', "%{$q}%");
            });
        }

        $coas = $query->get();
        $tipeCoas = TipeCoa::where('status_aktif', true)->orderBy('nama')->get();
        $parentCoas = Coa::where('is_postable', false)->orderBy('kode')->get();

        return view('accounting.coa', compact('coas', 'tipeCoas', 'parentCoas'));
    }

    public function coaStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:50', Rule::unique('coa', 'kode')],
            'nama' => ['required', 'string', 'max:255'],
            'tipe_coa_id' => ['required', 'exists:tipe_coa,id'],
            'parent_coa' => ['nullable', 'exists:coa,id'],
            'is_postable' => ['nullable', 'boolean'],
            'status_aktif' => ['nullable', 'boolean'],
            'deskripsi' => ['nullable', 'string'],
        ]);

        $tipe = TipeCoa::findOrFail($validated['tipe_coa_id']);

        $coa = Coa::create([
            'kode' => $validated['kode'],
            'nama' => $validated['nama'],
            'tipe_coa_id' => $tipe->id,
            'tipe_coa' => $tipe->nama,
            'parent_coa' => $validated['parent_coa'] ?? null,
            'is_postable' => $request->boolean('is_postable', true),
            'status_aktif' => $request->boolean('status_aktif', true),
            'deskripsi' => $validated['deskripsi'] ?? null,
        ]);

        AuditLog::record('create_coa', $coa, null, $coa->toArray());

        return back()->with('success', "Akun {$coa->kode} — {$coa->nama} berhasil ditambahkan.");
    }

    public function coaUpdate(Request $request, Coa $coa): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:50', Rule::unique('coa', 'kode')->ignore($coa->id)],
            'nama' => ['required', 'string', 'max:255'],
            'tipe_coa_id' => ['required', 'exists:tipe_coa,id'],
            'parent_coa' => ['nullable', 'exists:coa,id'],
            'is_postable' => ['nullable', 'boolean'],
            'status_aktif' => ['nullable', 'boolean'],
            'deskripsi' => ['nullable', 'string'],
        ]);

        $tipe = TipeCoa::findOrFail($validated['tipe_coa_id']);
        $old = $coa->toArray();

        $coa->update([
            'kode' => $validated['kode'],
            'nama' => $validated['nama'],
            'tipe_coa_id' => $tipe->id,
            'tipe_coa' => $tipe->nama,
            'parent_coa' => $validated['parent_coa'] ?? null,
            'is_postable' => $request->boolean('is_postable'),
            'status_aktif' => $request->boolean('status_aktif'),
            'deskripsi' => $validated['deskripsi'] ?? null,
        ]);

        AuditLog::record('update_coa', $coa, $old, $coa->fresh()->toArray());

        return back()->with('success', "Akun {$coa->kode} berhasil diperbarui.");
    }

    public function jurnalIndex(Request $request): View
    {
        $query = JurnalUmum::with(['rinci.coa'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id');

        if ($request->filled('dari')) {
            $query->whereDate('tanggal', '>=', $request->string('dari')->toString());
        }
        if ($request->filled('sampai')) {
            $query->whereDate('tanggal', '<=', $request->string('sampai')->toString());
        }
        if ($request->filled('q')) {
            $q = $request->string('q')->toString();
            $query->where(function ($sub) use ($q) {
                $sub->where('nomer', 'like', "%{$q}%")
                    ->orWhere('keterangan', 'like', "%{$q}%");
            });
        }

        $journals = $query->paginate(20)->withQueryString();
        $totalDebit = (clone $query)->toBase()->sum('debit');
        $totalKredit = (clone $query)->toBase()->sum('kredit');
        $postableCoas = Coa::where('is_postable', true)->where('status_aktif', true)->orderBy('kode')->get();

        return view('accounting.jurnal', compact('journals', 'totalDebit', 'totalKredit', 'postableCoas'));
    }

    public function jurnalStore(Request $request, AccountingService $accounting): RedirectResponse
    {
        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'nomer' => ['nullable', 'string', 'max:100', Rule::unique('jurnal_umum', 'nomer')],
            'keterangan' => ['required', 'string', 'max:500'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.coa_id' => ['required', 'exists:coa,id'],
            'lines.*.debit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.kredit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $lines = array_map(fn (array $row) => [
            'coa_id' => (int) $row['coa_id'],
            'debit' => (float) ($row['debit'] ?? 0),
            'kredit' => (float) ($row['kredit'] ?? 0),
            'catatan' => $row['catatan'] ?? null,
        ], $validated['lines']);

        $totalDebit = round(array_sum(array_column($lines, 'debit')), 2);
        $totalKredit = round(array_sum(array_column($lines, 'kredit')), 2);

        if ($totalDebit <= 0 || abs($totalDebit - $totalKredit) > 0.01) {
            return back()->withInput()->withErrors([
                'lines' => 'Total Debit dan Kredit harus lebih dari 0 dan seimbang (balance).',
            ]);
        }

        $nomer = ! empty($validated['nomer'])
            ? $validated['nomer']
            : 'JU-M-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));

        $jurnal = $accounting->postJournal(
            $nomer,
            $validated['tanggal'],
            'jurnal_umum_manual',
            0,
            $validated['keterangan'],
            $lines
        );

        if (! $jurnal) {
            return back()->withInput()->withErrors(['lines' => 'Gagal memposting jurnal umum. Pastikan minimal 2 baris akun valid dan balance.']);
        }

        AuditLog::record('create_jurnal_umum', $jurnal, null, $jurnal->load('rinci')->toArray());

        return redirect()->route('accounting.jurnal.index')->with('success', "Jurnal Umum {$jurnal->nomer} berhasil diposting ke Buku Besar.");
    }

    public function kasbankPenerimaanIndex(Request $request): View
    {
        $query = KasbankPenerimaan::with(['coa', 'rinci.coa'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id');

        if ($request->filled('dari')) {
            $query->whereDate('tanggal', '>=', $request->string('dari')->toString());
        }
        if ($request->filled('sampai')) {
            $query->whereDate('tanggal', '<=', $request->string('sampai')->toString());
        }

        $items = $query->paginate(20)->withQueryString();
        $kasbankCoas = Coa::where('is_postable', true)
            ->where('status_aktif', true)
            ->where('tipe_coa', 'Kasbank')
            ->orderBy('kode')
            ->get();
        $allCoas = Coa::where('is_postable', true)->where('status_aktif', true)->orderBy('kode')->get();

        return view('accounting.kasbank-penerimaan', compact('items', 'kasbankCoas', 'allCoas'));
    }

    public function kasbankPenerimaanStore(Request $request, AccountingService $accounting): RedirectResponse
    {
        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'coa_id' => ['required', 'exists:coa,id'],
            'keterangan' => ['required', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.coa_id' => ['required', 'exists:coa,id'],
            'items.*.nominal' => ['required', 'numeric', 'gt:0'],
            'items.*.catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $total = round(collect($validated['items'])->sum(fn ($r) => (float) $r['nominal']), 2);
        $nomer = 'KBM-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));

        $trx = DB::transaction(function () use ($validated, $total, $nomer, $accounting) {
            $trx = KasbankPenerimaan::create([
                'coa_id' => $validated['coa_id'],
                'nomer' => $nomer,
                'tanggal' => $validated['tanggal'],
                'keterangan' => $validated['keterangan'],
                'total' => $total,
            ]);

            foreach ($validated['items'] as $row) {
                $trx->rinci()->create([
                    'coa_id' => $row['coa_id'],
                    'nominal' => $row['nominal'],
                    'catatan' => $row['catatan'] ?? null,
                ]);
            }

            $accounting->postKasbankPenerimaan($trx);
            AuditLog::record('create_kasbank_penerimaan', $trx, null, $trx->load('rinci')->toArray());

            return $trx;
        });

        return redirect()->route('accounting.kasbank-penerimaan.index')
            ->with('success', "Kasbank Penerimaan {$trx->nomer} berhasil dicatat dan dijurnal.");
    }

    public function kasbankPembayaranIndex(Request $request): View
    {
        $query = KasbankPembayaran::with(['coa', 'rinci.coa'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id');

        if ($request->filled('dari')) {
            $query->whereDate('tanggal', '>=', $request->string('dari')->toString());
        }
        if ($request->filled('sampai')) {
            $query->whereDate('tanggal', '<=', $request->string('sampai')->toString());
        }

        $items = $query->paginate(20)->withQueryString();
        $kasbankCoas = Coa::where('is_postable', true)
            ->where('status_aktif', true)
            ->where('tipe_coa', 'Kasbank')
            ->orderBy('kode')
            ->get();
        $allCoas = Coa::where('is_postable', true)->where('status_aktif', true)->orderBy('kode')->get();

        return view('accounting.kasbank-pembayaran', compact('items', 'kasbankCoas', 'allCoas'));
    }

    public function kasbankPembayaranStore(Request $request, AccountingService $accounting): RedirectResponse
    {
        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'coa_id' => ['required', 'exists:coa,id'],
            'keterangan' => ['required', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.coa_id' => ['required', 'exists:coa,id'],
            'items.*.nominal' => ['required', 'numeric', 'gt:0'],
            'items.*.catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $total = round(collect($validated['items'])->sum(fn ($r) => (float) $r['nominal']), 2);
        $nomer = 'KBK-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));

        $trx = DB::transaction(function () use ($validated, $total, $nomer, $accounting) {
            $trx = KasbankPembayaran::create([
                'coa_id' => $validated['coa_id'],
                'nomer' => $nomer,
                'tanggal' => $validated['tanggal'],
                'keterangan' => $validated['keterangan'],
                'total' => $total,
            ]);

            foreach ($validated['items'] as $row) {
                $trx->rinci()->create([
                    'coa_id' => $row['coa_id'],
                    'nominal' => $row['nominal'],
                    'catatan' => $row['catatan'] ?? null,
                ]);
            }

            $accounting->postKasbankPembayaran($trx);
            AuditLog::record('create_kasbank_pembayaran', $trx, null, $trx->load('rinci')->toArray());

            return $trx;
        });

        return redirect()->route('accounting.kasbank-pembayaran.index')
            ->with('success', "Kasbank Pembayaran {$trx->nomer} berhasil dicatat dan dijurnal.");
    }

    public function labaRugiIndex(Request $request, AccountingService $accounting): View
    {
        $dari = $request->string('dari')->toString() ?: now()->startOfMonth()->toDateString();
        $sampai = $request->string('sampai')->toString() ?: now()->toDateString();

        $report = $accounting->getIncomeStatement($dari, $sampai);

        return view('accounting.laba-rugi', array_merge($report, compact('dari', 'sampai')));
    }

    public function neracaIndex(Request $request, AccountingService $accounting): View
    {
        $sampai = $request->string('sampai')->toString() ?: now()->toDateString();

        $report = $accounting->getBalanceSheet($sampai);

        return view('accounting.neraca', array_merge($report, compact('sampai')));
    }
}
