<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BukuBesar;
use App\Models\Coa;
use App\Models\JurnalUmum;
use App\Models\TipeCoa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        return view('accounting.jurnal', compact('journals', 'totalDebit', 'totalKredit'));
    }

    public function bukuBesarIndex(Request $request): View
    {
        $coas = Coa::where('is_postable', true)->orderBy('kode')->get();
        $selectedCoaId = $request->integer('coa_id') ?: $coas->first()?->id;

        $entries = collect();
        $totalDebit = 0.0;
        $totalKredit = 0.0;

        if ($selectedCoaId) {
            $query = BukuBesar::with('coa')
                ->where('coa_id', $selectedCoaId)
                ->orderBy('tanggal')
                ->orderBy('id');

            if ($request->filled('dari')) {
                $query->whereDate('tanggal', '>=', $request->string('dari')->toString());
            }
            if ($request->filled('sampai')) {
                $query->whereDate('tanggal', '<=', $request->string('sampai')->toString());
            }

            $entries = $query->get();
            $totalDebit = $entries->where('tipe_mutasi', 'debit')->sum(fn ($e) => (float) $e->nominal);
            $totalKredit = $entries->where('tipe_mutasi', 'kredit')->sum(fn ($e) => (float) $e->nominal);
        }

        $selectedCoa = $coas->firstWhere('id', $selectedCoaId);

        return view('accounting.bukubesar', compact('coas', 'selectedCoa', 'selectedCoaId', 'entries', 'totalDebit', 'totalKredit'));
    }
}
