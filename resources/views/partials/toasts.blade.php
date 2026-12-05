@if (session('success') || session('error') || $errors->any())
    <div id="toast-container" class="fixed top-5 right-5 z-50 flex flex-col gap-3 max-w-sm w-full pointer-events-none">
        @if (session('success'))
            <div data-toast
                 role="status"
                 class="pointer-events-auto bg-white border border-emerald-200 shadow-lg rounded-2xl px-4 py-3.5 flex items-start gap-3 transition-all duration-300">
                <div class="w-6 h-6 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0 text-xs font-bold">
                    ✓
                </div>
                <div class="flex-1 text-sm font-medium text-slate-800">
                    {{ session('success') }}
                </div>
                <button type="button" onclick="dismissToast(this.closest('[data-toast]'))"
                        class="text-slate-400 hover:text-slate-600 text-xs font-bold cursor-pointer shrink-0">
                    ✕
                </button>
            </div>
        @endif

        @if (session('error'))
            <div data-toast
                 role="alert"
                 class="pointer-events-auto bg-white border border-rose-200 shadow-lg rounded-2xl px-4 py-3.5 flex items-start gap-3 transition-all duration-300">
                <div class="w-6 h-6 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center shrink-0 text-xs font-bold">
                    !
                </div>
                <div class="flex-1 text-sm font-medium text-rose-800">
                    {{ session('error') }}
                </div>
                <button type="button" onclick="dismissToast(this.closest('[data-toast]'))"
                        class="text-slate-400 hover:text-slate-600 text-xs font-bold cursor-pointer shrink-0">
                    ✕
                </button>
            </div>
        @endif

        @if ($errors->any())
            <div data-toast
                 role="alert"
                 class="pointer-events-auto bg-white border border-rose-200 shadow-lg rounded-2xl px-4 py-3.5 flex items-start gap-3 transition-all duration-300">
                <div class="w-6 h-6 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center shrink-0 text-xs font-bold">
                    !
                </div>
                <div class="flex-1 text-sm text-rose-800">
                    @if ($errors->count() === 1)
                        <div class="font-medium">{{ $errors->first() }}</div>
                    @else
                        <div class="font-semibold mb-1">Erreurs de validation :</div>
                        <ul class="list-disc list-inside space-y-0.5 text-xs">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
                <button type="button" onclick="dismissToast(this.closest('[data-toast]'))"
                        class="text-slate-400 hover:text-slate-600 text-xs font-bold cursor-pointer shrink-0">
                    ✕
                </button>
            </div>
        @endif
    </div>

    <script>
        function dismissToast(el) {
            if (!el) return;
            el.classList.add('opacity-0', 'translate-y-2');
            setTimeout(() => el.remove(), 300);
        }
        document.querySelectorAll('#toast-container [data-toast]').forEach((toast) => {
            const delay = toast.getAttribute('role') === 'alert' ? 6000 : 4500;
            setTimeout(() => dismissToast(toast), delay);
        });
    </script>
@endif
