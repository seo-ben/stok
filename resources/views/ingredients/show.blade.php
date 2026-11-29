@extends('layouts.app')

@section('title', $ingredient->name)
@section('header', $ingredient->name)
@section('subheader')
    {{ $ingredient->category ?? 'Sans catégorie' }}
    @if ($ingredient->sku) • SKU : {{ $ingredient->sku }} @endif
    @if ($ingredient->supplier) • Fournisseur : {{ $ingredient->supplier->name }} @endif
@endsection

@section('actions')
    <a href="{{ route('ingredients.index') }}" class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-sm font-medium text-slate-700">
        ← Retour au stock
    </a>
@endsection

@section('content')
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs font-semibold uppercase text-slate-400">Quantité en stock</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">
                {{ rtrim(rtrim(number_format($ingredient->quantity, 3, ',', ' '), '0'), ',') }} {{ $ingredient->unit }}
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs font-semibold uppercase text-slate-400">Seuil minimum</div>
            <div class="text-2xl font-bold text-slate-700 mt-1">
                {{ rtrim(rtrim(number_format($ingredient->min_quantity, 3, ',', ' '), '0'), ',') }} {{ $ingredient->unit }}
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs font-semibold uppercase text-slate-400">Coût unitaire</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">
                {{ number_format($ingredient->cost_per_unit, 0, ',', ' ') }} FCFA
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs font-semibold uppercase text-slate-400">Valeur totale</div>
            <div class="text-2xl font-bold text-emerald-600 mt-1">
                {{ number_format($ingredient->total_value, 0, ',', ' ') }} FCFA
            </div>
        </div>
    </div>

    {{-- Nouveau mouvement rapide --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <h2 class="font-bold text-slate-900 mb-3">Enregistrer un mouvement sur cet article</h2>
        <form method="POST" action="{{ route('movements.store') }}" class="grid grid-cols-1 sm:grid-cols-5 gap-3 items-end">
            @csrf
            <input type="hidden" name="ingredient_id" value="{{ $ingredient->id }}">
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Type</label>
                <select name="type" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="in">Entrée</option>
                    <option value="out">Sortie</option>
                    <option value="adjustment">Ajustement (exact)</option>
                    <option value="waste">Perte / Casse</option>
                    <option value="return">Retour</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Quantité ({{ $ingredient->unit }})</label>
                <input type="number" step="0.001" min="0" name="quantity" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Référence</label>
                <input type="text" name="reference" placeholder="BL / Facture" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Motif</label>
                <input type="text" name="reason" placeholder="Commentaire" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-sm font-semibold cursor-pointer">
                Enregistrer
            </button>
        </form>
    </div>

    {{-- Historique --}}
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 font-bold text-slate-900">
            Historique des mouvements
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3 text-right">Quantité</th>
                        <th class="px-4 py-3 text-right">Avant → Après</th>
                        <th class="px-4 py-3">Référence / Motif</th>
                        <th class="px-4 py-3">Utilisateur</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($movements as $m)
                        <tr>
                            <td class="px-4 py-3 text-slate-600">{{ $m->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 font-medium">{{ $m->type_label }}</td>
                            <td class="px-4 py-3 text-right font-semibold">
                                {{ rtrim(rtrim(number_format($m->quantity, 3, ',', ' '), '0'), ',') }} {{ $ingredient->unit }}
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
                            <td colspan="6" class="px-4 py-8 text-center text-slate-500">Aucun mouvement pour cet article.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($movements->hasPages())
            <div class="px-4 py-3 border-t border-slate-200">{{ $movements->links() }}</div>
        @endif
    </div>
@endsection
