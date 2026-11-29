@extends('layouts.app')

@section('title', 'Mouvements de stock')
@section('header', 'Historique des mouvements')
@section('subheader', 'Traçabilité complète des entrées, sorties, ajustements et pertes')

@section('actions')
    <button type="button" onclick="document.getElementById('modal-new-mov').classList.remove('hidden')"
            class="px-4 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-sm font-semibold transition cursor-pointer">
        + Nouveau mouvement
    </button>
@endsection

@section('content')
    <form method="GET" action="{{ route('movements.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-[180px]">
            <label class="block text-xs font-semibold text-slate-500 mb-1">Recherche</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Article, référence, motif..."
                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div class="w-48">
            <label class="block text-xs font-semibold text-slate-500 mb-1">Article</label>
            <select name="ingredient_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="">Tous</option>
                @foreach ($ingredients as $ing)
                    <option value="{{ $ing->id }}" @selected((string) request('ingredient_id') === (string) $ing->id)>{{ $ing->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="w-40">
            <label class="block text-xs font-semibold text-slate-500 mb-1">Type</label>
            <select name="type" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="">Tous</option>
                @foreach ($types as $key => $label)
                    <option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-500 mb-1">Du</label>
            <input type="date" name="from" value="{{ request('from') }}" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-500 mb-1">Au</label>
            <input type="date" name="to" value="{{ request('to') }}" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div class="flex gap-2">
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-medium cursor-pointer">Filtrer</button>
            <a href="{{ route('movements.index') }}" class="px-3 py-2 rounded-xl border border-slate-300 text-sm text-slate-600">Réinitialiser</a>
        </div>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">Article</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3 text-right">Quantité</th>
                        <th class="px-4 py-3 text-right">Avant → Après</th>
                        <th class="px-4 py-3">Référence / Motif</th>
                        <th class="px-4 py-3">Opérateur</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($movements as $m)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ $m->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-900">
                                @if ($m->ingredient)
                                    <a href="{{ route('ingredients.show', $m->ingredient) }}" class="hover:text-orange-600">{{ $m->ingredient->name }}</a>
                                @else
                                    Article supprimé
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold
                                    {{ in_array($m->type, ['in', 'return']) ? 'bg-emerald-100 text-emerald-700' : ($m->type === 'adjustment' ? 'bg-blue-100 text-blue-700' : 'bg-rose-100 text-rose-700') }}">
                                    {{ $m->type_label }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right font-semibold">
                                {{ rtrim(rtrim(number_format($m->quantity, 3, ',', ' '), '0'), ',') }} {{ $m->ingredient?->unit }}
                            </td>
                            <td class="px-4 py-3 text-right text-slate-500">
                                {{ rtrim(rtrim(number_format($m->quantity_before, 3, ',', ' '), '0'), ',') }} → {{ rtrim(rtrim(number_format($m->quantity_after, 3, ',', ' '), '0'), ',') }}
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                {{ $m->reference ? "[{$m->reference}] " : '' }}{{ $m->reason ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-slate-500">{{ $m->user?->name ?? 'Système' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-slate-500">Aucun mouvement enregistré.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($movements->hasPages())
            <div class="px-4 py-3 border-t border-slate-200">{{ $movements->links() }}</div>
        @endif
    </div>

    {{-- Modal Nouveau Mouvement --}}
    <div id="modal-new-mov" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold text-slate-900">Nouveau mouvement de stock</h3>
                <button type="button" onclick="document.getElementById('modal-new-mov').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
            </div>
            <form method="POST" action="{{ route('movements.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Article *</label>
                    <select name="ingredient_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        @foreach ($ingredients as $ing)
                            <option value="{{ $ing->id }}">{{ $ing->name }} ({{ rtrim(rtrim(number_format($ing->quantity, 3, ',', ' '), '0'), ',') }} {{ $ing->unit }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Type *</label>
                    <select name="type" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        <option value="in">Entrée (Réception / Achat)</option>
                        <option value="out">Sortie (Consommation / Vente)</option>
                        <option value="adjustment">Ajustement (Nouveau stock exact)</option>
                        <option value="waste">Perte / Casse</option>
                        <option value="return">Retour</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Quantité *</label>
                        <input type="number" step="0.001" min="0" name="quantity" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Coût unit. (FCFA)</label>
                        <input type="number" step="0.01" min="0" name="unit_cost" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Référence</label>
                    <input type="text" name="reference" placeholder="BL / Facture" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Motif</label>
                    <input type="text" name="reason" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="document.getElementById('modal-new-mov').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-300 text-sm cursor-pointer">Annuler</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-sm font-semibold cursor-pointer">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
@endsection
