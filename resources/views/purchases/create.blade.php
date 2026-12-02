@extends('layouts.app')

@section('title', "Nouveau bon d'achat")
@section('header', "Nouveau bon d'achat / Réception groupée")
@section('subheader', "Saisissez plusieurs articles payés sur une même facture avec mise à jour automatique du stock")

@section('actions')
    <a href="{{ route('purchases.index') }}" class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-sm font-medium text-slate-700">
        ← Retour aux bons d'achat
    </a>
@endsection

@section('content')
    <form method="POST" action="{{ route('purchases.store') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf

        {{-- Informations de la facture --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Fournisseur</label>
                <select name="supplier_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">Fournisseur divers / non précisé</option>
                    @foreach ($suppliers as $sup)
                        <option value="{{ $sup->id }}" @selected(old('supplier_id') == $sup->id)>{{ $sup->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">N° Facture / Bon de livraison</label>
                <input type="text" name="reference" value="{{ old('reference') }}" placeholder="Ex: FAC-2026-045"
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Date d'achat *</label>
                <input type="date" name="purchased_at" value="{{ old('purchased_at', date('Y-m-d')) }}" required
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Notes / Observations</label>
                <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Mode de paiement, remarques..."
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Image / PDF de la facture (optionnel)</label>
                <input type="file" name="invoice_image" accept="image/*,.pdf"
                       class="w-full rounded-xl border border-slate-300 px-3 py-1.5 text-sm bg-white file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:bg-slate-100 file:text-slate-700 file:text-xs file:font-semibold">
            </div>
        </div>

        {{-- Lignes d'articles --}}
        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="font-bold text-slate-900">Articles achetés</h2>
                <button type="button" onclick="addRow()"
                        class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">
                    + Ajouter une ligne
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Article *</th>
                            <th class="px-4 py-3 w-36">Quantité *</th>
                            <th class="px-4 py-3 w-44">Prix unitaire (FCFA) *</th>
                            <th class="px-4 py-3 w-44 text-right">Sous-total</th>
                            <th class="px-4 py-3 w-16 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody id="purchase-lines" class="divide-y divide-slate-100"></tbody>
                    <tfoot class="bg-slate-50 border-t border-slate-200">
                        <tr>
                            <td colspan="3" class="px-4 py-4 text-right font-bold text-slate-700 uppercase text-xs">
                                Total payé :
                            </td>
                            <td class="px-4 py-4 text-right text-xl font-bold text-orange-600" id="grand-total">
                                0 FCFA
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('purchases.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 bg-white text-sm font-medium text-slate-700">
                Annuler
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-sm font-semibold cursor-pointer">
                Enregistrer le bon d'achat & entrer en stock
            </button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    const ingredientsData = @json($ingredientOptions);

    let lineIndex = 0;

    function formatFcfa(amount) {
        return Math.round(amount).toLocaleString('fr-FR') + ' FCFA';
    }

    function recalcTotals() {
        let total = 0;
        document.querySelectorAll('#purchase-lines tr').forEach((row) => {
            const qty = parseFloat(row.querySelector('.line-qty')?.value || 0);
            const cost = parseFloat(row.querySelector('.line-cost')?.value || 0);
            const sub = Math.max(0, qty * cost);
            total += sub;
            const subCell = row.querySelector('.line-subtotal');
            if (subCell) subCell.textContent = formatFcfa(sub);
        });
        document.getElementById('grand-total').textContent = formatFcfa(total);
    }

    function onIngredientChange(select) {
        const selected = ingredientsData.find((i) => String(i.id) === String(select.value));
        const row = select.closest('tr');
        if (selected && row) {
            row.querySelector('.line-unit').textContent = selected.unit;
            const costInput = row.querySelector('.line-cost');
            if (!costInput.value || parseFloat(costInput.value) === 0) {
                costInput.value = selected.cost;
            }
            recalcTotals();
        }
    }

    function addRow() {
        const idx = lineIndex++;
        const tbody = document.getElementById('purchase-lines');
        const tr = document.createElement('tr');

        const optionsHtml = ingredientsData.map((i) =>
            `<option value="${i.id}">${i.name} (${i.unit})</option>`
        ).join('');

        tr.innerHTML = `
            <td class="px-4 py-3">
                <select name="items[${idx}][ingredient_id]" required onchange="onIngredientChange(this)"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">-- Choisir un article --</option>
                    ${optionsHtml}
                </select>
            </td>
            <td class="px-4 py-3">
                <div class="flex items-center gap-1.5">
                    <input type="number" step="0.001" min="0.001" name="items[${idx}][quantity]" value="1" required
                           oninput="recalcTotals()"
                           class="line-qty w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <span class="line-unit text-xs text-slate-500 shrink-0"></span>
                </div>
            </td>
            <td class="px-4 py-3">
                <input type="number" step="0.01" min="0" name="items[${idx}][unit_cost]" value="0" required
                       oninput="recalcTotals()"
                       class="line-cost w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </td>
            <td class="px-4 py-3 text-right font-semibold text-slate-900 line-subtotal">
                0 FCFA
            </td>
            <td class="px-4 py-3 text-center">
                <button type="button" onclick="removeRow(this)"
                        class="px-2.5 py-1.5 rounded-lg text-rose-600 hover:bg-rose-50 text-xs font-semibold cursor-pointer">
                    ✕
                </button>
            </td>
        `;

        tbody.appendChild(tr);
        recalcTotals();
    }

    function removeRow(btn) {
        const tbody = document.getElementById('purchase-lines');
        if (tbody.children.length <= 1) return;
        btn.closest('tr').remove();
        recalcTotals();
    }

    document.addEventListener('DOMContentLoaded', () => {
        addRow();
    });
</script>
@endpush
