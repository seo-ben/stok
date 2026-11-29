@extends('layouts.app')

@section('title', 'Articles & Stock')
@section('header', 'Articles & Inventaire')
@section('subheader')
    Valeur totale active : <strong class="text-slate-900">{{ number_format($totalValue, 0, ',', ' ') }} FCFA</strong>
    • <strong class="text-rose-600">{{ $alertsCount }} alerte(s)</strong>
@endsection

@section('actions')
    <a href="{{ route('stock.pdf') }}" class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-sm font-medium text-slate-700 transition">
        Export PDF
    </a>
    <button type="button" onclick="openModal('modal-new-article')" class="px-4 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-sm font-semibold transition cursor-pointer">
        + Nouvel article
    </button>
@endsection

@section('content')
    {{-- Filtres --}}
    <form method="GET" action="{{ route('ingredients.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-[200px]">
            <label class="block text-xs font-semibold text-slate-500 mb-1">Rechercher</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Nom, code SKU, catégorie..."
                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div class="w-44">
            <label class="block text-xs font-semibold text-slate-500 mb-1">Catégorie</label>
            <select name="category" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="">Toutes</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>
                @endforeach
            </select>
        </div>

        <div class="w-48">
            <label class="block text-xs font-semibold text-slate-500 mb-1">Fournisseur</label>
            <select name="supplier_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="">Tous</option>
                @foreach ($suppliers as $sup)
                    <option value="{{ $sup->id }}" @selected((string) request('supplier_id') === (string) $sup->id)>{{ $sup->name }}</option>
                @endforeach
            </select>
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-700 pb-2 px-1">
            <input type="checkbox" name="alert" value="1" @checked(request()->boolean('alert')) class="rounded border-slate-300 text-orange-500">
            Alertes uniquement
        </label>

        <label class="flex items-center gap-2 text-sm text-slate-700 pb-2 px-1">
            <input type="checkbox" name="inactive" value="1" @checked($showInactive) class="rounded border-slate-300 text-orange-500">
            Archivés
        </label>

        <div class="flex gap-2">
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-medium cursor-pointer">
                Filtrer
            </button>
            <a href="{{ route('ingredients.index') }}" class="px-3 py-2 rounded-xl border border-slate-300 text-sm text-slate-600 hover:bg-slate-50">
                Réinitialiser
            </a>
        </div>
    </form>

    {{-- Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Article</th>
                        <th class="px-4 py-3">Catégorie / Fournisseur</th>
                        <th class="px-4 py-3 text-right">Stock actuel</th>
                        <th class="px-4 py-3 text-right">Seuil min</th>
                        <th class="px-4 py-3 text-right">Coût unit.</th>
                        <th class="px-4 py-3 text-right">Valeur</th>
                        <th class="px-4 py-3 text-center">Statut</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($ingredients as $item)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3">
                                <a href="{{ route('ingredients.show', $item) }}" class="font-semibold text-slate-900 hover:text-orange-600">
                                    {{ $item->name }}
                                </a>
                                @if ($item->sku)
                                    <div class="text-xs font-mono text-slate-400">{{ $item->sku }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                <div>{{ $item->category ?? '—' }}</div>
                                <div class="text-xs text-slate-400">{{ $item->supplier?->name ?? 'Aucun fournisseur' }}</div>
                            </td>
                            <td class="px-4 py-3 text-right font-semibold text-slate-900">
                                {{ rtrim(rtrim(number_format($item->quantity, 3, ',', ' '), '0'), ',') }} {{ $item->unit }}
                            </td>
                            <td class="px-4 py-3 text-right text-slate-500">
                                {{ rtrim(rtrim(number_format($item->min_quantity, 3, ',', ' '), '0'), ',') }} {{ $item->unit }}
                            </td>
                            <td class="px-4 py-3 text-right text-slate-600">
                                {{ number_format($item->cost_per_unit, 0, ',', ' ') }} FCFA
                            </td>
                            <td class="px-4 py-3 text-right font-medium text-slate-900">
                                {{ number_format($item->total_value, 0, ',', ' ') }} FCFA
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($item->stock_status === 'rupture')
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-700">Rupture</span>
                                @elseif ($item->stock_status === 'faible')
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">Faible</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">OK</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                <button type="button"
                                        onclick='openMovementModal(@json($item->id), @json($item->name), @json($item->unit), @json($item->cost_per_unit))'
                                        class="px-2.5 py-1.5 rounded-lg bg-orange-50 text-orange-700 hover:bg-orange-100 text-xs font-semibold cursor-pointer">
                                    ± Mouvement
                                </button>
                                <button type="button"
                                        onclick='openEditModal(@json($item))'
                                        class="px-2.5 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 text-xs font-medium text-slate-700 cursor-pointer">
                                    Modifier
                                </button>
                                <form method="POST" action="{{ route('ingredients.destroy', $item) }}" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-slate-200 hover:bg-rose-50 hover:text-rose-700 text-xs font-medium text-slate-500 cursor-pointer">
                                        {{ $item->active ? 'Archiver' : 'Réactiver' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-slate-500">
                                Aucun article trouvé.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($ingredients->hasPages())
            <div class="px-4 py-3 border-t border-slate-200">
                {{ $ingredients->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Nouvel Article --}}
    <div id="modal-new-article" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold text-slate-900">Nouvel article en stock</h3>
                <button type="button" onclick="closeModal('modal-new-article')" class="text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
            </div>
            <form method="POST" action="{{ route('ingredients.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Nom de l'article *</label>
                        <input type="text" name="name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Code SKU</label>
                        <input type="text" name="sku" placeholder="Ex: ING-005" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Unité *</label>
                        <input type="text" name="unit" required placeholder="kg, L, pièce, carton..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Quantité initiale</label>
                        <input type="number" step="0.001" min="0" name="quantity" value="0" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Seuil d'alerte (min)</label>
                        <input type="number" step="0.001" min="0" name="min_quantity" value="0" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Coût unitaire (FCFA)</label>
                        <input type="number" step="0.01" min="0" name="cost_per_unit" value="0" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Catégorie</label>
                        <input type="text" name="category" placeholder="Ex: Boissons, Emballages" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Fournisseur</label>
                        <select name="supplier_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                            <option value="">Aucun</option>
                            @foreach ($suppliers as $sup)
                                <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeModal('modal-new-article')" class="px-4 py-2 rounded-xl border border-slate-300 text-sm cursor-pointer">Annuler</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-sm font-semibold cursor-pointer">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Modifier Article --}}
    <div id="modal-edit-article" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold text-slate-900">Modifier l'article</h3>
                <button type="button" onclick="closeModal('modal-edit-article')" class="text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
            </div>
            <form id="form-edit-article" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Nom *</label>
                        <input type="text" name="name" id="edit-name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Code SKU</label>
                        <input type="text" name="sku" id="edit-sku" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Unité *</label>
                        <input type="text" name="unit" id="edit-unit" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Seuil d'alerte</label>
                        <input type="number" step="0.001" min="0" name="min_quantity" id="edit-min_quantity" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Coût unitaire (FCFA)</label>
                        <input type="number" step="0.01" min="0" name="cost_per_unit" id="edit-cost_per_unit" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Catégorie</label>
                        <input type="text" name="category" id="edit-category" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Fournisseur</label>
                        <select name="supplier_id" id="edit-supplier_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                            <option value="">Aucun</option>
                            @foreach ($suppliers as $sup)
                                <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeModal('modal-edit-article')" class="px-4 py-2 rounded-xl border border-slate-300 text-sm cursor-pointer">Annuler</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold cursor-pointer">Mettre à jour</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Mouvement Rapide --}}
    <div id="modal-movement" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold text-slate-900">Mouvement : <span id="mov-item-name"></span></h3>
                <button type="button" onclick="closeModal('modal-movement')" class="text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
            </div>
            <form method="POST" action="{{ route('movements.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="ingredient_id" id="mov-ingredient-id">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Type de mouvement *</label>
                    <select name="type" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        <option value="in">Entrée (Réception / Achat)</option>
                        <option value="out">Sortie (Consommation / Vente)</option>
                        <option value="adjustment">Ajustement (Nouveau stock exact)</option>
                        <option value="waste">Perte / Casse / Péremption</option>
                        <option value="return">Retour</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Quantité (<span id="mov-unit"></span>) *</label>
                        <input type="number" step="0.001" min="0" name="quantity" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Coût unitaire (FCFA)</label>
                        <input type="number" step="0.01" min="0" name="unit_cost" id="mov-unit-cost" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Référence (N° Bon de livraison / Facture)</label>
                    <input type="text" name="reference" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Motif / Observation</label>
                    <input type="text" name="reason" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeModal('modal-movement')" class="px-4 py-2 rounded-xl border border-slate-300 text-sm cursor-pointer">Annuler</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-sm font-semibold cursor-pointer">Valider le mouvement</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function openModal(id) {
        document.getElementById(id).classList.remove('hidden');
    }
    function closeModal(id) {
        document.getElementById(id).classList.add('hidden');
    }
    function openEditModal(item) {
        document.getElementById('form-edit-article').action = `/articles/${item.id}`;
        document.getElementById('edit-name').value = item.name ?? '';
        document.getElementById('edit-sku').value = item.sku ?? '';
        document.getElementById('edit-unit').value = item.unit ?? '';
        document.getElementById('edit-min_quantity').value = item.min_quantity ?? 0;
        document.getElementById('edit-cost_per_unit').value = item.cost_per_unit ?? 0;
        document.getElementById('edit-category').value = item.category ?? '';
        document.getElementById('edit-supplier_id').value = item.supplier_id ?? '';
        openModal('modal-edit-article');
    }
    function openMovementModal(id, name, unit, cost) {
        document.getElementById('mov-ingredient-id').value = id;
        document.getElementById('mov-item-name').textContent = name;
        document.getElementById('mov-unit').textContent = unit;
        document.getElementById('mov-unit-cost').value = cost ?? 0;
        openModal('modal-movement');
    }
</script>
@endpush
