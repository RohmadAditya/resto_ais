<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\MenuCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class MenuCategoryController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            $query = MenuCategory::withCount('menuItems');

            if ($request->filled('status')) {
                $query->where('is_active', $request->boolean('status'));
            }

            return DataTables::eloquent($query)
                ->editColumn('sort_order', fn (MenuCategory $c) => '<span class="tabular-nums text-slate-500">'.e($c->sort_order).'</span>')
                ->editColumn('name', fn (MenuCategory $c) => '<span class="font-semibold text-slate-800">'.e($c->name).'</span>')
                ->editColumn('menu_items_count', fn (MenuCategory $c) => '<span class="text-slate-600 tabular-nums">'.e($c->menu_items_count).' menu</span>')
                ->editColumn('is_active', fn (MenuCategory $c) => $c->is_active
                    ? '<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold bg-emerald-50 text-emerald-700">Aktif</span>'
                    : '<span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold bg-slate-100 text-slate-500">Nonaktif</span>')
                ->addColumn('action', function (MenuCategory $c) {
                    $payload = [
                        'title' => 'Edit Kategori: '.$c->name,
                        'action' => route('master.categories.update', $c),
                        'deleteAction' => route('master.categories.destroy', $c),
                        'data' => [
                            'name' => $c->name,
                            'sort_order' => (int) $c->sort_order,
                            'is_active' => (bool) $c->is_active,
                        ],
                    ];

                    return '<button type="button" data-open-edit="'.e(json_encode($payload)).'" class="inline-flex items-center rounded-lg bg-amber-50 hover:bg-amber-100 text-[#5D3A1A] px-3 py-1.5 font-semibold transition-colors cursor-pointer">Edit</button>';
                })
                ->rawColumns(['sort_order', 'name', 'menu_items_count', 'is_active', 'action'])
                ->toJson();
        }

        $initialEdit = null;
        if ($request->filled('edit')) {
            $item = MenuCategory::find($request->integer('edit'));
            if ($item) {
                $initialEdit = [
                    'title' => 'Edit Kategori: '.$item->name,
                    'action' => route('master.categories.update', $item),
                    'deleteAction' => route('master.categories.destroy', $item),
                    'data' => [
                        'name' => $item->name,
                        'sort_order' => (int) $item->sort_order,
                        'is_active' => (bool) $item->is_active,
                    ],
                ];
            }
        }

        return view('master.categories.index', compact('initialEdit'));
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('master.categories.index', ['create' => 1]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('menu_categories', 'name')],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'Nama kategori sudah terdaftar.',
        ]);

        $category = MenuCategory::create([
            'name' => $validated['name'],
            'sort_order' => $validated['sort_order'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLog::record('create_menu_category', $category, null, $category->toArray());

        return redirect()->route('master.categories.index')->with('success', 'Kategori menu berhasil ditambahkan.');
    }

    public function edit(MenuCategory $category): RedirectResponse
    {
        return redirect()->route('master.categories.index', ['edit' => $category->id]);
    }

    public function update(Request $request, MenuCategory $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('menu_categories', 'name')->ignore($category->id)],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'Nama kategori sudah terdaftar.',
        ]);

        $old = $category->toArray();
        $category->update([
            'name' => $validated['name'],
            'sort_order' => $validated['sort_order'],
            'is_active' => $request->boolean('is_active'),
        ]);

        AuditLog::record('update_menu_category', $category, $old, $category->fresh()->toArray());

        return redirect()->route('master.categories.index')->with('success', 'Kategori menu berhasil diperbarui.');
    }

    public function destroy(MenuCategory $category): RedirectResponse
    {
        $old = $category->toArray();
        $category->delete();
        AuditLog::record('delete_menu_category', $category, $old, null);

        return redirect()->route('master.categories.index')->with('success', 'Kategori menu berhasil dihapus (Soft Delete).');
    }
}
