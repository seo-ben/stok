<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\PurchaseReceipt;
use App\Models\PurchaseReceiptItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PurchaseReceiptController extends Controller
{
    public function index(Request $request): View
    {
        $query = PurchaseReceipt::query()
            ->with(['supplier', 'user'])
            ->withCount('items')
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->string('search')->toString();
                $q->where(function ($sub) use ($search) {
                    $sub->where('reference', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($request->filled('supplier_id'), fn ($q) => $q->where('supplier_id', $request->integer('supplier_id')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('purchased_at', '>=', $request->string('from')->toString()))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('purchased_at', '<=', $request->string('to')->toString()));

        $totalSpent = (float) (clone $query)->sum('total_amount');

        $receipts = $query
            ->orderByDesc('purchased_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $suppliers = Supplier::orderBy('name')->get();

        return view('purchases.index', compact('receipts', 'suppliers', 'totalSpent'));
    }

    public function create(): View
    {
        $ingredients = Ingredient::where('active', true)->orderBy('name')->get();
        $ingredientOptions = $ingredients->map(fn ($i) => [
            'id' => $i->id,
            'name' => $i->name,
            'unit' => $i->unit,
            'cost' => $i->cost_per_unit,
        ])->values();
        $suppliers = Supplier::orderBy('name')->get();

        return view('purchases.create', compact('ingredients', 'ingredientOptions', 'suppliers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $shopId = $request->user()->shop_id;

        $validated = $request->validate([
            'supplier_id' => ['nullable', Rule::exists('suppliers', 'id')->where('shop_id', $shopId)],
            'reference' => ['nullable', 'string', 'max:100'],
            'purchased_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'invoice_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.ingredient_id' => ['required', Rule::exists('ingredients', 'id')->where('shop_id', $shopId)],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
        ]);

        $invoicePath = $request->hasFile('invoice_image')
            ? $request->file('invoice_image')->store('invoices', 'public')
            : null;

        $receipt = DB::transaction(function () use ($validated, $request, $invoicePath) {
            $receipt = PurchaseReceipt::create([
                'supplier_id' => $validated['supplier_id'] ?? null,
                'user_id' => $request->user()?->id,
                'reference' => ($validated['reference'] ?? null) ?: null,
                'purchased_at' => $validated['purchased_at'],
                'total_amount' => 0,
                'notes' => ($validated['notes'] ?? null) ?: null,
                'invoice_image' => $invoicePath,
            ]);

            $totalAmount = 0;

            foreach ($validated['items'] as $line) {
                $ingredient = Ingredient::lockForUpdate()->findOrFail($line['ingredient_id']);
                $qty = (float) $line['quantity'];
                $unitCost = (float) $line['unit_cost'];
                $lineTotal = round($qty * $unitCost, 2);
                $totalAmount += $lineTotal;

                PurchaseReceiptItem::create([
                    'purchase_receipt_id' => $receipt->id,
                    'ingredient_id' => $ingredient->id,
                    'quantity' => $qty,
                    'unit_cost' => $unitCost,
                    'line_total' => $lineTotal,
                ]);

                $quantityBefore = (float) $ingredient->quantity;
                $quantityAfter = $quantityBefore + $qty;

                StockMovement::create([
                    'ingredient_id' => $ingredient->id,
                    'user_id' => $request->user()?->id,
                    'type' => 'in',
                    'quantity' => $qty,
                    'quantity_before' => $quantityBefore,
                    'quantity_after' => $quantityAfter,
                    'unit_cost' => $unitCost,
                    'reason' => "Bon d'achat #{$receipt->id}",
                    'reference' => $receipt->reference,
                ]);

                $updates = ['quantity' => $quantityAfter];
                if ($unitCost > 0) {
                    $updates['cost_per_unit'] = $unitCost;
                }
                $ingredient->update($updates);
            }

            $receipt->update(['total_amount' => round($totalAmount, 2)]);

            return $receipt;
        });

        return redirect()
            ->route('purchases.show', $receipt)
            ->with('success', "Bon d'achat #{$receipt->id} enregistré et stock mis à jour.");
    }

    public function show(PurchaseReceipt $purchase): View
    {
        $purchase->load(['supplier', 'user', 'items.ingredient']);

        return view('purchases.show', ['receipt' => $purchase]);
    }

    public function invoice(PurchaseReceipt $purchase)
    {
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('public');
        abort_unless($purchase->invoice_image && $disk->exists($purchase->invoice_image), 404);

        return $disk->response($purchase->invoice_image);
    }
}
