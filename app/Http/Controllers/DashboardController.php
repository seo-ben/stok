<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $activeQuery = Ingredient::query()->where('active', true);

        $totalArticles = (clone $activeQuery)->count();
        $totalValue = (float) (clone $activeQuery)->sum(DB::raw('quantity * cost_per_unit'));
        $ruptureCount = (clone $activeQuery)->where('quantity', '<=', 0)->count();
        $lowStockCount = (clone $activeQuery)
            ->where('quantity', '>', 0)
            ->whereColumn('quantity', '<=', 'min_quantity')
            ->count();

        $alerts = (clone $activeQuery)
            ->with('supplier')
            ->whereColumn('quantity', '<=', 'min_quantity')
            ->orderByRaw('CASE WHEN quantity <= 0 THEN 0 ELSE 1 END, quantity ASC')
            ->limit(10)
            ->get();

        $recentMovements = StockMovement::query()
            ->with(['ingredient', 'user'])
            ->latest()
            ->limit(10)
            ->get();

        $todayMovementsCount = StockMovement::query()
            ->whereDate('created_at', today())
            ->count();

        $suppliersCount = Supplier::count();

        return view('dashboard', compact(
            'totalArticles',
            'totalValue',
            'ruptureCount',
            'lowStockCount',
            'alerts',
            'recentMovements',
            'todayMovementsCount',
            'suppliersCount'
        ));
    }
}
