<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class IngredientController extends Controller
{
    public function index(Request $request): View
    {
        $showInactive = $request->boolean('inactive');

        $ingredients = Ingredient::query()
            ->with('supplier')
            ->where('active', !$showInactive)
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->toString();
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')->toString()))
            ->when($request->filled('supplier_id'), fn ($q) => $q->where('supplier_id', $request->integer('supplier_id')))
            ->when($request->boolean('alert'), fn ($q) => $q->whereColumn('quantity', '<=', 'min_quantity'))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        $categories = Ingredient::query()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $suppliers = Supplier::orderBy('name')->get();

        $totalValue = (float) Ingredient::where('active', true)->sum(DB::raw('quantity * cost_per_unit'));
        $alertsCount = Ingredient::where('active', true)->whereColumn('quantity', '<=', 'min_quantity')->count();

        return view('ingredients.index', compact(
            'ingredients',
            'categories',
            'suppliers',
            'totalValue',
            'alertsCount',
            'showInactive'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $shopId = $request->user()->shop_id;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'sku' => ['nullable', 'string', 'max:64', Rule::unique('ingredients', 'sku')->where('shop_id', $shopId)],
            'unit' => ['required', 'string', 'max:30'],
            'quantity' => ['nullable', 'numeric', 'min:0'],
            'min_quantity' => ['nullable', 'numeric', 'min:0'],
            'cost_per_unit' => ['nullable', 'numeric', 'min:0'],
            'category' => ['nullable', 'string', 'max:100'],
            'supplier_id' => ['nullable', Rule::exists('suppliers', 'id')->where('shop_id', $shopId)],
        ]);

        DB::transaction(function () use ($validated, $request) {
            $initialQty = (float) ($validated['quantity'] ?? 0);

            $ingredient = Ingredient::create([
                'name' => $validated['name'],
                'sku' => ($validated['sku'] ?? null) ?: null,
                'unit' => $validated['unit'],
                'quantity' => $initialQty,
                'min_quantity' => (float) ($validated['min_quantity'] ?? 0),
                'cost_per_unit' => (float) ($validated['cost_per_unit'] ?? 0),
                'category' => ($validated['category'] ?? null) ?: null,
                'supplier_id' => ($validated['supplier_id'] ?? null) ?: null,
                'active' => true,
            ]);

            if ($initialQty > 0) {
                StockMovement::create([
                    'ingredient_id' => $ingredient->id,
                    'user_id' => $request->user()?->id,
                    'type' => 'in',
                    'quantity' => $initialQty,
                    'quantity_before' => 0,
                    'quantity_after' => $initialQty,
                    'unit_cost' => $ingredient->cost_per_unit,
                    'reason' => 'Stock initial à la création',
                ]);
            }
        });

        return redirect()
            ->route('ingredients.index')
            ->with('success', 'Article ajouté au stock.');
    }

    public function show(Ingredient $ingredient): View
    {
        $ingredient->load('supplier');
        $movements = $ingredient->movements()
            ->with('user')
            ->latest()
            ->paginate(30);

        return view('ingredients.show', compact('ingredient', 'movements'));
    }

    public function update(Request $request, Ingredient $ingredient): RedirectResponse
    {
        $shopId = $request->user()->shop_id;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'sku' => ['nullable', 'string', 'max:64', Rule::unique('ingredients', 'sku')->where('shop_id', $shopId)->ignore($ingredient->id)],
            'unit' => ['required', 'string', 'max:30'],
            'min_quantity' => ['nullable', 'numeric', 'min:0'],
            'cost_per_unit' => ['nullable', 'numeric', 'min:0'],
            'category' => ['nullable', 'string', 'max:100'],
            'supplier_id' => ['nullable', Rule::exists('suppliers', 'id')->where('shop_id', $shopId)],
            'active' => ['nullable', 'boolean'],
        ]);

        $ingredient->update([
            'name' => $validated['name'],
            'sku' => ($validated['sku'] ?? null) ?: null,
            'unit' => $validated['unit'],
            'min_quantity' => (float) ($validated['min_quantity'] ?? 0),
            'cost_per_unit' => (float) ($validated['cost_per_unit'] ?? 0),
            'category' => ($validated['category'] ?? null) ?: null,
            'supplier_id' => ($validated['supplier_id'] ?? null) ?: null,
            'active' => $request->has('active') ? $request->boolean('active') : $ingredient->active,
        ]);

        return back()->with('success', 'Article mis à jour.');
    }

    public function destroy(Ingredient $ingredient): RedirectResponse
    {
        $ingredient->update(['active' => !$ingredient->active]);

        $msg = $ingredient->active ? 'Article réactivé.' : 'Article archivé.';

        return redirect()
            ->route('ingredients.index')
            ->with('success', $msg);
    }
}
