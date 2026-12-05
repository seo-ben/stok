<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapport de Stock</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
        h1 { font-size: 18px; margin: 0 0 4px 0; color: #0f172a; }
        .meta { font-size: 10px; color: #64748b; margin-bottom: 16px; }
        .summary { width: 100%; margin-bottom: 16px; border-collapse: collapse; }
        .summary td { border: 1px solid #cbd5e1; padding: 8px 10px; background: #f8fafc; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.items th, table.items td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        table.items th { background: #0f172a; color: #ffffff; font-size: 10px; text-transform: uppercase; }
        .right { text-align: right !important; }
        .badge-rupture { color: #be123c; font-weight: bold; }
        .badge-faible { color: #b45309; font-weight: bold; }
        .badge-ok { color: #047857; font-weight: bold; }
    </style>
</head>
<body>
    <h1>État du Stock — {{ $shopName ?? 'GestionStock' }}</h1>
    <div class="meta">
        Généré le {{ now()->format('d/m/Y à H:i') }} par {{ $userName }}
    </div>

    <table class="summary">
        <tr>
            <td><strong>Articles actifs :</strong> {{ $totalItems }}</td>
            <td><strong>Alertes (Rupture / Faible) :</strong> {{ $alerts->count() }}</td>
            <td><strong>Valeur totale :</strong> {{ number_format($totalValue, 0, ',', ' ') }} FCFA</td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Article</th>
                <th>Catégorie</th>
                <th>Fournisseur</th>
                <th class="right">Quantité</th>
                <th class="right">Seuil min</th>
                <th class="right">Coût unit.</th>
                <th class="right">Valeur</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($ingredients as $item)
                <tr>
                    <td>{{ $item->name }}</td>
                    <td>{{ $item->category ?? '—' }}</td>
                    <td>{{ $item->supplier?->name ?? '—' }}</td>
                    <td class="right">{{ rtrim(rtrim(number_format($item->quantity, 3, ',', ' '), '0'), ',') }} {{ $item->unit }}</td>
                    <td class="right">{{ rtrim(rtrim(number_format($item->min_quantity, 3, ',', ' '), '0'), ',') }} {{ $item->unit }}</td>
                    <td class="right">{{ number_format($item->cost_per_unit, 0, ',', ' ') }} FCFA</td>
                    <td class="right">{{ number_format($item->total_value, 0, ',', ' ') }} FCFA</td>
                    <td>
                        @if ($item->stock_status === 'rupture')
                            <span class="badge-rupture">RUPTURE</span>
                        @elseif ($item->stock_status === 'faible')
                            <span class="badge-faible">FAIBLE</span>
                        @else
                            <span class="badge-ok">OK</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
