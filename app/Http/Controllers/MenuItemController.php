<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MenuItemController extends Controller
{
    public function index(Request $request): View
    {
        $query = MenuItem::with('category');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->string('type')->toString());
        }

        $items = $query->orderBy('name')->paginate(10)->withQueryString();
        $categories = MenuCategory::where('is_active', true)->orderBy('sort_order')->get();

        return view('master.menus.index', compact('items', 'categories'));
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
