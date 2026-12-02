@extends('layouts.app')

@section('title', "Bons d'achat")
@section('header', "Bons d'achat & Réceptions groupées")
@section('subheader')
    Total des achats filtrés : <strong class="text-slate-900">{{ number_format($totalSpent, 0, ',', ' ') }} FCFA</strong>
@endsection

@section('actions')
    <a href="{{ route('purchases.create') }}"
       class="px-4 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-sm font-semibold transition">
        + Nouveau bon d'achat
    </a>
@endsection

@section('content')
    <form method="GET" action="{{ route('purchases.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-[200px]">
            <label class="block text-xs font-semibold text-slate-500 mb-1">Rechercher</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="N° facture, fournisseur, notes..."
                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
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
            <a href="{{ route('purchases.index') }}" class="px-3 py-2 rounded-xl border border-slate-300 text-sm text-slate-600">Réinitialiser</a>
        </div>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">N° / Référence</th>
                        <th class="px-4 py-3">Date d'achat</th>
                        <th class="px-4 py-3">Fournisseur</th>
                        <th class="px-4 py-3 text-center">Lignes</th>
                        <th class="px-4 py-3 text-right">Montant payé</th>
                        <th class="px-4 py-3">Saisi par</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($receipts as $receipt)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3">
                                <a href="{{ route('purchases.show', $receipt) }}" class="font-semibold text-slate-900 hover:text-orange-600">
                                    Bon #{{ $receipt->id }}
                                </a>
                                @if ($receipt->reference)
                                    <div class="text-xs font-mono text-slate-400">Réf: {{ $receipt->reference }}</div>
                                @endif
                                @if ($receipt->invoice_image)
                                    <span class="inline-block mt-1 px-2 py-0.5 rounded-md bg-sky-50 text-sky-700 text-[10px] font-semibold">Facture jointe</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $receipt->purchased_at->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $receipt->supplier?->name ?? 'Fournisseur non précisé' }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">
                                    {{ $receipt->items_count }} article(s)
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right font-bold text-slate-900">
                                {{ number_format($receipt->total_amount, 0, ',', ' ') }} FCFA
                            </td>
                            <td class="px-4 py-3 text-slate-500">{{ $receipt->user?->name ?? 'Système' }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('purchases.show', $receipt) }}"
                                   class="px-3 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 text-xs font-medium text-slate-700">
                                    Détails
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-slate-500">
                                Aucun bon d'achat enregistré pour le moment.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($receipts->hasPages())
            <div class="px-4 py-3 border-t border-slate-200">{{ $receipts->links() }}</div>
        @endif
    </div>
@endsection
