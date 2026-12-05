<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlatformShopController extends Controller
{
    public function index(): View
    {
        $shops = Shop::query()
            ->withCount(['users', 'ingredients', 'suppliers'])
            ->with(['users' => fn ($q) => $q->select('id', 'shop_id', 'name', 'email', 'role')->orderBy('id')])
            ->latest()
            ->get();

        $types = Shop::TYPES;

        return view('platform.shops', compact('shops', 'types'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(array_keys(Shop::TYPES))],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'admin_name' => ['required', 'string', 'max:150'],
            'admin_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'admin_password' => ['required', 'string', 'min:6'],
        ]);

        DB::transaction(function () use ($validated) {
            $shop = Shop::create([
                'name' => $validated['name'],
                'type' => $validated['type'],
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'active' => true,
            ]);

            User::create([
                'shop_id' => $shop->id,
                'name' => $validated['admin_name'],
                'email' => $validated['admin_email'],
                'role' => 'admin',
                'password' => $validated['admin_password'],
            ]);
        });

        return redirect()
            ->route('platform.shops.index')
            ->with('success', "Boutique « {$validated['name']} » créée avec son compte administrateur.");
    }

    public function toggle(Shop $shop): RedirectResponse
    {
        $shop->update(['active' => !$shop->active]);

        $status = $shop->active ? 'activée' : 'suspendue';

        return redirect()
            ->route('platform.shops.index')
            ->with('success', "Boutique « {$shop->name} » {$status}.");
    }

    public function update(Request $request, Shop $shop): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(array_keys(Shop::TYPES))],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        $shop->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
        ]);

        return redirect()
            ->route('platform.shops.index')
            ->with('success', "Boutique « {$shop->name} » mise à jour.");
    }

    public function storeUser(Request $request, Shop $shop): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        User::create([
            'shop_id' => $shop->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => 'admin',
            'password' => $validated['password'],
        ]);

        return redirect()
            ->route('platform.shops.index')
            ->with('success', "Compte « {$validated['email']} » ajouté à {$shop->name}.");
    }
}
