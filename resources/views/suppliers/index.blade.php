@extends('layouts.app')

@section('title', 'Fournisseurs')
@section('header', 'Fournisseurs')
@section('subheader', 'Gestion du carnet fournisseurs')

@section('actions')
    <button type="button" onclick="document.getElementById('modal-new-supplier').classList.remove('hidden')"
            class="px-4 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-sm font-semibold transition cursor-pointer">
        + Nouveau fournisseur
    </button>
@endsection

@section('content')
    <form method="GET" action="{{ route('suppliers.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 flex gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Rechercher par nom, téléphone ou e-mail..."
               class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm">
        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-medium cursor-pointer">Rechercher</button>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Nom</th>
                        <th class="px-4 py-3">Téléphone</th>
                        <th class="px-4 py-3">E-mail</th>
                        <th class="px-4 py-3">Adresse</th>
                        <th class="px-4 py-3 text-center">Articles</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($suppliers as $sup)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-semibold text-slate-900">{{ $sup->name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $sup->phone ?? '—' }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $sup->email ?? '—' }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $sup->address ?? '—' }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">
                                    {{ $sup->ingredients_count }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                <button type="button" onclick='openEditSupplier(@json($sup))'
                                        class="px-2.5 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 text-xs font-medium text-slate-700 cursor-pointer">
                                    Modifier
                                </button>
                                <form method="POST" action="{{ route('suppliers.destroy', $sup) }}" class="inline" onsubmit="return confirm('Supprimer ce fournisseur ?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-slate-200 hover:bg-rose-50 hover:text-rose-700 text-xs font-medium text-slate-500 cursor-pointer">
                                        Supprimer
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-500">Aucun fournisseur enregistré.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($suppliers->hasPages())
            <div class="px-4 py-3 border-t border-slate-200">{{ $suppliers->links() }}</div>
        @endif
    </div>

    {{-- Modal Nouveau Fournisseur --}}
    <div id="modal-new-supplier" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold text-slate-900">Nouveau fournisseur</h3>
                <button type="button" onclick="document.getElementById('modal-new-supplier').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
            </div>
            <form method="POST" action="{{ route('suppliers.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Nom *</label>
                    <input type="text" name="name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Téléphone</label>
                    <input type="text" name="phone" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">E-mail</label>
                    <input type="email" name="email" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Adresse</label>
                    <input type="text" name="address" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Notes</label>
                    <textarea name="notes" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="document.getElementById('modal-new-supplier').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-300 text-sm cursor-pointer">Annuler</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-sm font-semibold cursor-pointer">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Modifier Fournisseur --}}
    <div id="modal-edit-supplier" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold text-slate-900">Modifier le fournisseur</h3>
                <button type="button" onclick="document.getElementById('modal-edit-supplier').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
            </div>
            <form id="form-edit-supplier" method="POST" class="space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Nom *</label>
                    <input type="text" name="name" id="sup-name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Téléphone</label>
                    <input type="text" name="phone" id="sup-phone" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">E-mail</label>
                    <input type="email" name="email" id="sup-email" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Adresse</label>
                    <input type="text" name="address" id="sup-address" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Notes</label>
                    <textarea name="notes" id="sup-notes" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="document.getElementById('modal-edit-supplier').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-300 text-sm cursor-pointer">Annuler</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold cursor-pointer">Mettre à jour</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function openEditSupplier(sup) {
        document.getElementById('form-edit-supplier').action = `/fournisseurs/${sup.id}`;
        document.getElementById('sup-name').value = sup.name ?? '';
        document.getElementById('sup-phone').value = sup.phone ?? '';
        document.getElementById('sup-email').value = sup.email ?? '';
        document.getElementById('sup-address').value = sup.address ?? '';
        document.getElementById('sup-notes').value = sup.notes ?? '';
        document.getElementById('modal-edit-supplier').classList.remove('hidden');
    }
</script>
@endpush
