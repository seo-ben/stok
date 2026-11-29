@extends('layouts.app')

@section('title', 'Tableau de bord')
@section('header', 'Tableau de bord du stock')
@section('subheader', 'Vue globale des articles, alertes et mouvements récents')

@section('actions')
    <a href="{{ route('stock.pdf') }}" class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-sm font-medium text-slate-700 transition">
        Télécharger PDF
    </a>
    <a href="{{ route('ingredients.index') }}" class="px-4 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-sm font-semibold transition">
        Gérer le stock
    </a>
@endsection

@section('content')
    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Articles actifs</div>
            <div class="text-2xl font-bold text-slate-900 mt-2">{{ $totalArticles }}</div>
            <div class="text-xs text-slate-500 mt-1">{{ $suppliersCount }} fournisseur(s)</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Valeur totale du stock</div>
            <div class="text-2xl font-bold text-emerald-600 mt-2">{{ number_format($totalValue, 0, ',', ' ') }} FCFA</div>
            <div class="text-xs text-slate-500 mt-1">Valorisation au coût unitaire</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Alertes stock</div>
            <div class="text-2xl font-bold text-rose-600 mt-2">{{ $ruptureCount + $lowStockCount }}</div>
            <div class="text-xs text-slate-500 mt-1">{{ $ruptureCount }} en rupture • {{ $lowStockCount }} faible(s)</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Mouvements aujourd'hui</div>
            <div class="text-2xl font-bold text-slate-900 mt-2">{{ $todayMovementsCount }}</div>
            <div class="text-xs text-slate-500 mt-1">Entrées, sorties & ajustements</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Alerts --}}
        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="font-bold text-slate-900">Articles en alerte (Rupture / Seuil bas)</h2>
                <a href="{{ route('ingredients.index', ['alert' => 1]) }}" class="text-xs font-semibold text-orange-600 hover:underline">
                    Voir tout
                </a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($alerts as $item)
                    <div class="px-5 py-3.5 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('ingredients.show', $item) }}" class="font-semibold text-slate-900 hover:text-orange-600 truncate block">
                                {{ $item->name }}
                            </a>
                            <div class="text-xs text-slate-500">
                                {{ $item->category ?? 'Sans catégorie' }}
                                @if ($item->supplier) • {{ $item->supplier->name }} @endif
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $item->quantity <= 0 ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800' }}">
                                {{ rtrim(rtrim(number_format($item->quantity, 3, ',', ' '), '0'), ',') }} {{ $item->unit }}
                            </span>
                            <div class="text-[11px] text-slate-400 mt-0.5">
                                Min : {{ rtrim(rtrim(number_format($item->min_quantity, 3, ',', ' '), '0'), ',') }} {{ $item->unit }}
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-sm text-slate-500">
                        Aucune alerte de stock. Tout est au-dessus du seuil minimum.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Recent Movements --}}
        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="font-bold text-slate-900">Derniers mouvements</h2>
                <a href="{{ route('movements.index') }}" class="text-xs font-semibold text-orange-600 hover:underline">
                    Historique complet
                </a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($recentMovements as $m)
                    <div class="px-5 py-3.5 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="font-semibold text-slate-900 truncate">{{ $m->ingredient?->name ?? 'Article supprimé' }}</div>
                            <div class="text-xs text-slate-500">
                                {{ $m->type_label }}
                                @if ($m->reference) • Réf: {{ $m->reference }} @endif
                                • {{ $m->created_at->format('d/m/Y H:i') }}
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="font-semibold text-sm {{ in_array($m->type, ['in', 'return']) ? 'text-emerald-600' : ($m->type === 'adjustment' ? 'text-blue-600' : 'text-rose-600') }}">
                                {{ in_array($m->type, ['in', 'return']) ? '+' : ($m->type === 'adjustment' ? '=' : '-') }}{{ rtrim(rtrim(number_format($m->quantity, 3, ',', ' '), '0'), ',') }} {{ $m->ingredient?->unit }}
                            </div>
                            <div class="text-[11px] text-slate-400">
                                {{ rtrim(rtrim(number_format($m->quantity_before, 3, ',', ' '), '0'), ',') }} → {{ rtrim(rtrim(number_format($m->quantity_after, 3, ',', ' '), '0'), ',') }}
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-sm text-slate-500">
                        Aucun mouvement enregistré pour le moment.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
