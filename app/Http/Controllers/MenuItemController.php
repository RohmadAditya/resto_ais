<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class MenuItemController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            $query = MenuItem::with('category')->select('menu_items.*');

            if ($request->filled('category_id')) {
                $query->where('category_id', $request->integer('category_id'));
            }

            if ($request->filled('type')) {
                $query->where('type', $request->string('type')->toString());
            }

            return DataTables::eloquent($query)
                ->editColumn('code', fn (MenuItem $m) => '<span class="font-mono text-slate-500">'.e($m->code).'</span>')
                ->editColumn('name', fn (MenuItem $m) => '<span class="font-semibold text-slate-800">'.e($m->name).'</span>')
                ->addColumn('category_name', fn (MenuItem $m) => '<span class="text-slate-600">'.e($m->category?->name ?? '-').'</span>')
                ->editColumn('type', fn (MenuItem $m) => $m->type === 'single_portion'
                    ? '<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-medium bg-amber-50 text-[#5D3A1A]">Porsi Tunggal</span>'
                    : '<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-medium bg-sky-50 text-sky-700">Paket Menu</span>')
                ->editColumn('selling_price', fn (MenuItem $m) => '<span class="font-semibold tabular-nums">Rp '.number_format((float) $m->selling_price, 0, ',', '.').'</span>')
                ->editColumn('stock_qty', function (MenuItem $m) {
                    if ($m->type === 'package') {
                        return '<span class="text-slate-400">—</span>';
                    }
                    $cls = $m->isLowStock() ? 'text-rose-600' : 'text-slate-700';

                    return '<span class="font-semibold tabular-nums '.$cls.'">'.e($m->stock_qty).'</span>';
                })
                ->editColumn('is_active', fn (MenuItem $m) => $m->is_active
                    ? '<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold bg-emerald-50 text-emerald-700">Aktif</span>'
                    : '<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold bg-slate-100 text-slate-500">Nonaktif</span>')
                ->addColumn('action', fn (MenuItem $m) => '<a href="'.e(route('master.menus.edit', $m)).'" class="inline-flex items-center rounded-lg bg-amber-50 hover:bg-amber-100 text-[#5D3A1A] px-3 py-1.5 font-semibold transition-colors">Edit</a>')
                ->filterColumn('category_name', function ($query, $keyword) {
                    $query->whereHas('category', fn ($q) => $q->where('name', 'like', "%{$keyword}%"));
                })
                ->rawColumns(['code', 'name', 'category_name', 'type', 'selling_price', 'stock_qty', 'is_active', 'action'])
                ->toJson();
        }

        $categories = MenuCategory::where('is_active', true)->orderBy('sort_order')->get();

        return view('master.menus.index', compact('categories'));
    }

    public function create(): View
    {
        $categories = MenuCategory::where('is_active', true)->orderBy('sort_order')->get();

        return view('master.menus.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('menu_items', 'code')],
            'name' => ['required', 'string', 'max:150', Rule::unique('menu_items', 'name')],
            'category_id' => ['required', 'exists:menu_categories,id'],
            'type' => ['required', 'in:single_portion,package'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'stock_qty' => ['nullable', 'integer', 'min:0'],
            'low_stock_threshold' => ['required', 'integer', 'min:0'],
            'package_items_text' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'code.unique' => 'Kode menu sudah digunakan.',
            'name.unique' => 'Nama menu sudah digunakan.',
        ]);

        $packageItems = null;
        if ($validated['type'] === 'package' && ! empty($validated['package_items_text'])) {
            $packageItems = array_values(array_filter(array_map('trim', explode("\n", $validated['package_items_text']))));
        }

        $item = MenuItem::create([
            'code' => strtoupper($validated['code']),
            'name' => $validated['name'],
            'category_id' => $validated['category_id'],
            'type' => $validated['type'],
            'selling_price' => $validated['selling_price'],
            'stock_qty' => $validated['type'] === 'single_portion' ? ($validated['stock_qty'] ?? 0) : 0,
            'low_stock_threshold' => $validated['type'] === 'single_portion' ? $validated['low_stock_threshold'] : 0,
            'package_items' => $packageItems,
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLog::record('create_menu_item', $item, null, $item->toArray());

        return redirect()->route('master.menus.index')->with('success', 'Menu & Paket berhasil ditambahkan.');
    }

    public function edit(MenuItem $menu): View
    {
        $categories = MenuCategory::orderBy('sort_order')->get();

        return view('master.menus.edit', compact('menu', 'categories'));
    }

    public function update(Request $request, MenuItem $menu): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('menu_items', 'code')->ignore($menu->id)],
            'name' => ['required', 'string', 'max:150', Rule::unique('menu_items', 'name')->ignore($menu->id)],
            'category_id' => ['required', 'exists:menu_categories,id'],
            'type' => ['required', 'in:single_portion,package'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'stock_qty' => ['nullable', 'integer', 'min:0'],
            'low_stock_threshold' => ['required', 'integer', 'min:0'],
            'package_items_text' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'code.unique' => 'Kode menu sudah digunakan.',
            'name.unique' => 'Nama menu sudah digunakan.',
        ]);

        $packageItems = null;
        if ($validated['type'] === 'package' && ! empty($validated['package_items_text'])) {
            $packageItems = array_values(array_filter(array_map('trim', explode("\n", $validated['package_items_text']))));
        }

        $old = $menu->toArray();
        $menu->update([
            'code' => strtoupper($validated['code']),
            'name' => $validated['name'],
            'category_id' => $validated['category_id'],
            'type' => $validated['type'],
            'selling_price' => $validated['selling_price'],
            'stock_qty' => $validated['type'] === 'single_portion' ? ($validated['stock_qty'] ?? $menu->stock_qty) : 0,
            'low_stock_threshold' => $validated['type'] === 'single_portion' ? $validated['low_stock_threshold'] : 0,
            'package_items' => $packageItems,
            'is_active' => $request->boolean('is_active'),
        ]);

        AuditLog::record('update_menu_item', $menu, $old, $menu->fresh()->toArray());

        return redirect()->route('master.menus.index')->with('success', 'Menu & Paket berhasil diperbarui.');
    }

    public function destroy(MenuItem $menu): RedirectResponse
    {
        $old = $menu->toArray();
        $menu->delete();
        AuditLog::record('delete_menu_item', $menu, $old, null);

        return redirect()->route('master.menus.index')->with('success', 'Menu & Paket berhasil dihapus (Soft Delete).');
    }
}
