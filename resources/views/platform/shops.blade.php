<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Plateforme — Gestion des Boutiques</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-900 antialiased min-h-screen">
    <header class="bg-slate-900 text-white border-b border-slate-800">
        <div class="max-w-6xl mx-auto px-6 py-4 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <img src="{{ asset('favicon.svg') }}" alt="Logo" class="w-9 h-9 rounded-xl">
                <div>
                    <div class="font-bold text-base">GestionStock — Plateforme Privée</div>
                    <div class="text-xs text-slate-400">Enregistrement des boutiques & restaurants</div>
                </div>
            </div>
            <div class="flex items-center gap-4 text-sm">
                <span class="text-slate-300 hidden sm:inline">{{ auth()->user()->email }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 font-medium cursor-pointer">
                        Déconnexion
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-6 py-8 space-y-8">
        {{-- Formulaire création nouvelle boutique --}}
        <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <h2 class="text-lg font-bold text-slate-900 mb-4">Enregistrer une nouvelle boutique / restaurant</h2>
            <form method="POST" action="{{ route('platform.shops.store') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Nom de l'établissement *</label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Ex: Restaurant Le Palmier"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Type *</label>
                    <select name="type" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                        @foreach ($types as $key => $label)
                            <option value="{{ $key }}" @selected(old('type', 'restaurant') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Téléphone</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" placeholder="Ex: +229 ..."
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Adresse</label>
                    <input type="text" name="address" value="{{ old('address') }}" placeholder="Quartier, ville..."
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Nom du gérant (Admin) *</label>
                    <input type="text" name="admin_name" value="{{ old('admin_name') }}" required placeholder="Ex: Jean Dupont"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Email de connexion *</label>
                    <input type="email" name="admin_email" value="{{ old('admin_email') }}" required placeholder="gerant@boutique.com"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Mot de passe *</label>
                    <input type="text" name="admin_password" required minlength="6" placeholder="Min. 6 caractères"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
                </div>

                <div class="md:col-span-3 flex justify-end pt-2">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-semibold text-sm transition cursor-pointer">
                        + Créer la boutique et son accès
                    </button>
                </div>
            </form>
        </section>

        {{-- Liste des boutiques --}}
        <section class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-lg font-bold text-slate-900">Boutiques enregistrées ({{ $shops->count() }})</h2>
            </div>

            <div class="divide-y divide-slate-200">
                @forelse ($shops as $shop)
                    <div class="p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                        <div class="space-y-1.5">
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <span class="text-base font-bold text-slate-900">{{ $shop->name }}</span>
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700">{{ $shop->type_label }}</span>
                                @if ($shop->active)
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Active</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-800">Suspendue</span>
                                @endif
                            </div>
                            <div class="text-xs text-slate-500">
                                {{ $shop->ingredients_count }} article(s) • {{ $shop->suppliers_count }} fournisseur(s) • {{ $shop->users_count }} compte(s)
                                @if ($shop->phone) • {{ $shop->phone }} @endif
                                @if ($shop->address) • {{ $shop->address }} @endif
                            </div>
                            <div class="text-xs text-slate-600 pt-1">
                                <span class="font-semibold">Comptes :</span>
                                @foreach ($shop->users as $u)
                                    <span class="inline-block bg-slate-100 rounded px-2 py-0.5 mr-1 mb-1">{{ $u->name }} ({{ $u->email }})</span>
                                @endforeach
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <details class="relative">
                                <summary class="list-none px-3.5 py-2 rounded-lg text-xs font-semibold bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 cursor-pointer">
                                    Modifier
                                </summary>
                                <form method="POST" action="{{ route('platform.shops.update', $shop) }}"
                                      class="mt-2 p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-2 w-72">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="name" value="{{ $shop->name }}" required placeholder="Nom" class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                    <select name="type" required class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                        @foreach ($types as $key => $label)
                                            <option value="{{ $key }}" @selected($shop->type === $key)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="phone" value="{{ $shop->phone }}" placeholder="Téléphone" class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                    <input type="text" name="address" value="{{ $shop->address }}" placeholder="Adresse" class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                    <button type="submit" class="w-full py-1.5 rounded bg-orange-500 hover:bg-orange-600 text-white text-xs font-semibold cursor-pointer">
                                        Mettre à jour
                                    </button>
                                </form>
                            </details>

                            <form method="POST" action="{{ route('platform.shops.toggle', $shop) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="px-3.5 py-2 rounded-lg text-xs font-semibold transition cursor-pointer {{ $shop->active ? 'bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200' }}">
                                    {{ $shop->active ? 'Suspendre' : 'Réactiver' }}
                                </button>
                            </form>

                            <details class="relative">
                                <summary class="list-none px-3.5 py-2 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 cursor-pointer">
                                    + Ajouter un compte
                                </summary>
                                <form method="POST" action="{{ route('platform.shops.users.store', $shop) }}"
                                      class="mt-2 p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-2 w-72">
                                    @csrf
                                    <input type="text" name="name" required placeholder="Nom" class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                    <input type="email" name="email" required placeholder="Email" class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                    <input type="text" name="password" required minlength="6" placeholder="Mot de passe" class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                    <button type="submit" class="w-full py-1.5 rounded bg-slate-900 text-white text-xs font-semibold cursor-pointer">
                                        Enregistrer
                                    </button>
                                </form>
                            </details>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-sm text-slate-500">Aucune boutique enregistrée.</div>
                @endforelse
            </div>
        </section>
    </main>

    @include('partials.toasts')
</body>
</html>
