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
                ->addColumn('action', function (MenuItem $m) {
                    $payload = [
                        'title' => 'Edit Menu: '.$m->name,
                        'action' => route('master.menus.update', $m),
                        'deleteAction' => route('master.menus.destroy', $m),
                        'data' => [
                            'code' => $m->code,
                            'name' => $m->name,
                            'category_id' => $m->category_id,
                            'type' => $m->type,
                            'selling_price' => (int) $m->selling_price,
                            'stock_qty' => (int) $m->stock_qty,
                            'low_stock_threshold' => (int) $m->low_stock_threshold,
                            'package_items_text' => implode("\n", $m->package_items ?? []),
                            'is_active' => (bool) $m->is_active,
                        ],
                    ];

                    return '<button type="button" data-open-edit="'.e(json_encode($payload)).'" class="inline-flex items-center rounded-lg bg-amber-50 hover:bg-amber-100 text-[#5D3A1A] px-3 py-1.5 font-semibold transition-colors cursor-pointer">Edit</button>';
                })
                ->filterColumn('category_name', function ($query, $keyword) {
                    $query->whereHas('category', fn ($q) => $q->where('name', 'like', "%{$keyword}%"));
                })
                ->rawColumns(['code', 'name', 'category_name', 'type', 'selling_price', 'stock_qty', 'is_active', 'action'])
                ->toJson();
        }

        $categories = MenuCategory::where('is_active', true)->orderBy('sort_order')->get();

        $initialEdit = null;
        if ($request->filled('edit')) {
            $item = MenuItem::find($request->integer('edit'));
            if ($item) {
                $initialEdit = [
                    'title' => 'Edit Menu: '.$item->name,
                    'action' => route('master.menus.update', $item),
                    'deleteAction' => route('master.menus.destroy', $item),
                    'data' => [
                        'code' => $item->code,
                        'name' => $item->name,
                        'category_id' => $item->category_id,
                        'type' => $item->type,
                        'selling_price' => (int) $item->selling_price,
                        'stock_qty' => (int) $item->stock_qty,
                        'low_stock_threshold' => (int) $item->low_stock_threshold,
                        'package_items_text' => implode("\n", $item->package_items ?? []),
                        'is_active' => (bool) $item->is_active,
                    ],
                ];
            }
        }

        return view('master.menus.index', compact('categories', 'initialEdit'));
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('master.menus.index', ['create' => 1]);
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

    public function edit(MenuItem $menu): RedirectResponse
    {
        return redirect()->route('master.menus.index', ['edit' => $menu->id]);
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
