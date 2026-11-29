<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Gestion de Stock') — Glace Royale</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-900 antialiased">
    <div class="min-h-screen flex flex-col md:flex-row">
        {{-- Sidebar --}}
        <aside class="w-full md:w-64 bg-slate-900 text-slate-100 flex flex-col shrink-0">
            <div class="px-6 py-5 border-b border-slate-800 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('favicon.svg') }}" alt="Logo GestionStock" class="w-9 h-9 rounded-xl shadow-sm shrink-0">
                    <div>
                        <div class="font-bold text-base tracking-tight leading-none">GestionStock</div>
                        <div class="text-xs text-slate-400 mt-1">Module SQLite Autonome</div>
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
            <header class="bg-white border-b border-slate-200 px-6 py-4 flex flex-wrap items-center justify-between gap-4">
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
                @if ($errors->any())
                    <div class="rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm">
                        <div class="font-semibold mb-1">Erreurs de validation :</div>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    @if (session('success'))
        <div id="toast-success"
             role="status"
             class="fixed top-5 right-5 z-50 max-w-sm w-full bg-white border border-emerald-200 shadow-lg rounded-2xl px-4 py-3.5 flex items-start gap-3 transition-all duration-300">
            <div class="w-6 h-6 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0 text-xs font-bold">
                ✓
            </div>
            <div class="flex-1 text-sm font-medium text-slate-800">
                {{ session('success') }}
            </div>
            <button type="button" onclick="dismissSuccessToast()"
                    class="text-slate-400 hover:text-slate-600 text-xs font-bold cursor-pointer shrink-0">
                ✕
            </button>
        </div>
        <script>
            function dismissSuccessToast() {
                const toast = document.getElementById('toast-success');
                if (!toast) return;
                toast.classList.add('opacity-0', 'translate-y-2');
                setTimeout(() => toast.remove(), 300);
            }
            setTimeout(dismissSuccessToast, 4000);
        </script>
    @endif

    @stack('scripts')
</body>
</html>
