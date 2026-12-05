<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Gestion de Stock') — {{ auth()->user()->shop?->name ?? 'GestionStock' }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-900 antialiased">
    <div class="min-h-screen flex flex-col md:flex-row">
        {{-- Sidebar --}}
        <aside class="w-full md:w-64 bg-slate-900 text-slate-100 flex flex-col shrink-0 md:sticky md:top-0 md:h-screen md:overflow-y-auto">
            <div class="px-6 py-5 border-b border-slate-800 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('favicon.svg') }}" alt="Logo GestionStock" class="w-9 h-9 rounded-xl shadow-sm shrink-0">
                    <div>
                        <div class="font-bold text-base tracking-tight leading-none">GestionStock</div>
                        <div class="text-xs text-slate-400 mt-1 truncate max-w-[150px]">{{ auth()->user()->shop?->name ?? 'Plateforme' }}</div>
                    </div>
                </div>
            </div>

            <nav class="flex-1 px-3 py-4 space-y-1 text-sm font-medium">
                <a href="{{ route('dashboard') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('dashboard') ? 'bg-orange-500 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span>Tableau de bord</span>
                </a>
                <a href="{{ route('ingredients.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('ingredients.*') ? 'bg-orange-500 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span>Articles & Stock</span>
                </a>
                <a href="{{ route('movements.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('movements.*') ? 'bg-orange-500 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span>Mouvements</span>
                </a>
                <a href="{{ route('purchases.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('purchases.*') ? 'bg-orange-500 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span>Bons d'achat</span>
                </a>
                <a href="{{ route('suppliers.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('suppliers.*') ? 'bg-orange-500 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span>Fournisseurs</span>
                </a>
                <a href="{{ route('stock.pdf') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white transition">
                    <span>Export PDF A4</span>
                </a>
            </nav>

            <div class="p-4 border-t border-slate-800 text-xs text-slate-400">
                <div class="font-medium text-slate-200 truncate">{{ auth()->user()->name }}</div>
                <div class="truncate mb-3">{{ auth()->user()->email }}</div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full py-2 px-3 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 font-medium transition cursor-pointer">
                        Déconnexion
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main content --}}
        <div class="flex-1 flex flex-col min-w-0">
            <header class="sticky top-0 z-30 bg-white border-b border-slate-200 px-6 py-4 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-xl font-bold text-slate-900">@yield('header', 'Tableau de bord')</h1>
                    @hasSection('subheader')
                        <p class="text-sm text-slate-500 mt-0.5">@yield('subheader')</p>
                    @endif
                </div>
                <div class="flex items-center gap-2">
                    @yield('actions')
                </div>
            </header>

            <main class="flex-1 p-6 space-y-6">
                @yield('content')
            </main>
        </div>
    </div>

    @include('partials.toasts')

    @stack('scripts')
</body>
</html>
