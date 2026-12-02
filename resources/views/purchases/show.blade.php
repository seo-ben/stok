@extends('layouts.app')

@section('title', "Bon d'achat #{$receipt->id}")
@section('header', "Bon d'achat #{$receipt->id}")
@section('subheader')
    Date : {{ $receipt->purchased_at->format('d/m/Y') }}
    @if ($receipt->reference) • Réf : {{ $receipt->reference }} @endif
    @if ($receipt->supplier) • Fournisseur : {{ $receipt->supplier->name }} @endif
@endsection

@section('actions')
    <a href="{{ route('purchases.index') }}" class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-sm font-medium text-slate-700">
        ← Retour aux bons d'achat
    </a>
    <a href="{{ route('purchases.create') }}" class="px-4 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-sm font-semibold">
        + Nouveau bon d'achat
    </a>
@endsection

@section('content')
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs font-semibold uppercase text-slate-400">Fournisseur</div>
            <div class="text-lg font-bold text-slate-900 mt-1">{{ $receipt->supplier?->name ?? 'Non précisé' }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs font-semibold uppercase text-slate-400">Nombre d'articles</div>
            <div class="text-lg font-bold text-slate-900 mt-1">{{ $receipt->items->count() }} ligne(s)</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs font-semibold uppercase text-slate-400">Montant total payé</div>
            <div class="text-2xl font-bold text-orange-600 mt-1">{{ number_format($receipt->total_amount, 0, ',', ' ') }} FCFA</div>
        </div>
    </div>

    @if ($receipt->notes)
        <div class="bg-white rounded-2xl border border-slate-200 p-4 text-sm text-slate-700">
            <strong class="text-slate-900">Notes :</strong> {{ $receipt->notes }}
        </div>
    @endif

    @if ($receipt->invoice_image)
        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-bold text-slate-900">Facture jointe</h2>
                <a href="{{ route('purchases.invoice', $receipt) }}" target="_blank"
                   class="px-3.5 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">
                    Ouvrir / Télécharger la facture
                </a>
            </div>
            @if (!str_ends_with(strtolower($receipt->invoice_image), '.pdf'))
                <img src="{{ route('purchases.invoice', $receipt) }}" alt="Facture bon d'achat #{{ $receipt->id }}"
                     class="max-h-96 rounded-xl border border-slate-200 object-contain">
            @endif
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 font-bold text-slate-900">
            Détail des articles réceptionnés
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Article</th>
                        <th class="px-4 py-3 text-right">Quantité achetée</th>
                        <th class="px-4 py-3 text-right">Coût unitaire</th>
                        <th class="px-4 py-3 text-right">Sous-total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($receipt->items as $item)
                        <tr>
                            <td class="px-4 py-3 font-semibold text-slate-900">
                                @if ($item->ingredient)
                                    <a href="{{ route('ingredients.show', $item->ingredient) }}" class="hover:text-orange-600">
                                        {{ $item->ingredient->name }}
                                    </a>
                                @else
                                    Article supprimé
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                {{ rtrim(rtrim(number_format($item->quantity, 3, ',', ' '), '0'), ',') }} {{ $item->ingredient?->unit }}
                            </td>
                            <td class="px-4 py-3 text-right text-slate-600">
                                {{ number_format($item->unit_cost, 0, ',', ' ') }} FCFA
                            </td>
                            <td class="px-4 py-3 text-right font-bold text-slate-900">
                                {{ number_format($item->line_total, 0, ',', ' ') }} FCFA
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-slate-50 border-t border-slate-200">
                    <tr>
                        <td colspan="3" class="px-4 py-3 text-right font-bold text-slate-700 uppercase text-xs">Total payé :</td>
                        <td class="px-4 py-3 text-right font-bold text-orange-600 text-base">
                            {{ number_format($receipt->total_amount, 0, ',', ' ') }} FCFA
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
@endsection
