<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\StockMovement;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StockMovementController extends Controller
{
    public function index(Request $request): View
    {
        $movements = StockMovement::query()
            ->with(['ingredient', 'user'])
            ->when($request->filled('ingredient_id'), fn ($q) => $q->where('ingredient_id', $request->integer('ingredient_id')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')->toString()))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->string('from')->toString()))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->string('to')->toString()))
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->string('search')->toString();
                $q->where(function ($sub) use ($search) {
                    $sub->where('reference', 'like', "%{$search}%")
                        ->orWhere('reason', 'like', "%{$search}%")
                        ->orWhereHas('ingredient', fn ($iq) => $iq->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(30)
            ->withQueryString();

        $ingredients = Ingredient::where('active', true)->orderBy('name')->get();
        $types = StockMovement::TYPES;

        return view('movements.index', compact('movements', 'ingredients', 'types'));
    }

    public function store(Request $request): RedirectResponse
    {
        $shopId = $request->user()->shop_id;
        $minQty = $request->input('type') === 'adjustment' ? 0 : 0.001;

        $validated = $request->validate([
            'ingredient_id' => ['required', Rule::exists('ingredients', 'id')->where('shop_id', $shopId)],
            'type' => ['required', 'in:in,out,adjustment,waste,return'],
            'quantity' => ['required', 'numeric', "min:{$minQty}"],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'reason' => ['nullable', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($validated, $request) {
            $ingredient = Ingredient::lockForUpdate()->findOrFail($validated['ingredient_id']);
            $quantityBefore = (float) $ingredient->quantity;
            $qty = (float) $validated['quantity'];

            if ($validated['type'] === 'adjustment') {
                $quantityAfter = max(0, $qty);
            } elseif (in_array($validated['type'], ['in', 'return'], true)) {
                $quantityAfter = $quantityBefore + $qty;
            } else {
                $quantityAfter = max(0, $quantityBefore - $qty);
            }

            StockMovement::create([
                'ingredient_id' => $ingredient->id,
                'user_id' => $request->user()?->id,
                'type' => $validated['type'],
                'quantity' => $qty,
                'quantity_before' => $quantityBefore,
                'quantity_after' => $quantityAfter,
                'unit_cost' => $validated['unit_cost'] ?? $ingredient->cost_per_unit,
                'reason' => $validated['reason'] ?? null,
                'reference' => $validated['reference'] ?? null,
            ]);

            $updates = ['quantity' => $quantityAfter];
            if ($validated['type'] === 'in' && isset($validated['unit_cost']) && $validated['unit_cost'] !== null) {
                $updates['cost_per_unit'] = (float) $validated['unit_cost'];
            }

            $ingredient->update($updates);
        });

        return back()->with('success', 'Mouvement de stock enregistré.');
    }

    public function reportPdf(Request $request): Response
    {
        $ingredients = Ingredient::query()
            ->with('supplier')
            ->where('active', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        $alerts = $ingredients->filter(fn (Ingredient $i) => $i->quantity <= $i->min_quantity);
        $totalValue = $ingredients->sum(fn (Ingredient $i) => $i->quantity * $i->cost_per_unit);
        $totalItems = $ingredients->count();
        $userName = $request->user()?->name ?? 'Gestionnaire Stock';
        $shopName = $request->user()?->shop?->name ?? 'GestionStock';

        $pdf = Pdf::loadView('reports.stock-pdf', compact(
            'ingredients',
            'alerts',
            'totalValue',
            'totalItems',
            'userName',
            'shopName'
        ))->setPaper('a4', 'portrait');

        return $pdf->download('Rapport_Stock_' . date('Y-m-d') . '.pdf');
    }
}
