@extends('admin.layouts.admin')

@section('title', 'Produits — Marketplace')
@section('page-title', 'Produits du marché')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <form method="GET" action="{{ route('admin.products.index') }}" class="flex flex-wrap gap-2">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Rechercher un produit..."
            class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm w-64 focus:outline-none focus:ring-2 focus:ring-dokun-green">
        <select name="availability" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
            <option value="">Tous</option>
            <option value="available" @selected(request('availability') === 'available')>En ligne</option>
            <option value="hidden" @selected(request('availability') === 'hidden')>Masqués</option>
        </select>
        <button class="bg-dokun-green text-white px-4 py-2.5 rounded-xl text-sm font-bold">Filtrer</button>
    </form>
    <p class="text-sm font-semibold text-slate-500">{{ $products->total() }} produit(s)</p>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
    @if($products->isEmpty())
        <div class="text-center py-16 text-slate-400">
            <p class="font-semibold">Aucun produit trouvé.</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50 text-xs font-bold text-slate-500 uppercase tracking-wider">
                        <th class="text-left px-6 py-4">Produit</th>
                        <th class="text-left px-6 py-4 hidden sm:table-cell">Artisan</th>
                        <th class="text-left px-6 py-4 hidden md:table-cell">Catégorie</th>
                        <th class="text-left px-6 py-4">Prix</th>
                        <th class="text-left px-6 py-4 hidden sm:table-cell">Stock</th>
                        <th class="text-left px-6 py-4">Visibilité</th>
                        <th class="text-left px-6 py-4">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @foreach($products as $product)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-12 h-12 rounded-xl object-cover bg-slate-100">
                                    <div>
                                        <p class="font-bold text-slate-900">{{ $product->name }}</p>
                                        <a href="{{ route('marketplace.show', $product) }}" target="_blank" class="text-xs text-dokun-green font-semibold hover:underline">Voir la fiche</a>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 hidden sm:table-cell text-sm text-slate-600">
                                {{ $product->artisan->professional_name ?? (($product->artisan->first_name ?? '').' '.($product->artisan->last_name ?? '')) }}
                            </td>
                            <td class="px-6 py-4 hidden md:table-cell text-sm text-slate-500">{{ $product->category ?: '—' }}</td>
                            <td class="px-6 py-4 text-sm font-bold text-slate-800 whitespace-nowrap">{{ number_format((float) $product->price, 0, ',', ' ') }} FCFA</td>
                            <td class="px-6 py-4 hidden sm:table-cell text-sm text-slate-600">{{ $product->stock === null ? '∞' : $product->stock }}</td>
                            <td class="px-6 py-4">
                                <div class="flex flex-col gap-1">
                                    <span class="inline-flex w-fit px-2.5 py-1 rounded-full text-xs font-bold {{ $product->is_available ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $product->is_available ? 'En ligne' : 'Masqué' }}
                                    </span>
                                    @if($product->is_featured)
                                        <span class="inline-flex w-fit px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700">Coup de cœur</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex gap-2 flex-wrap">
                                    <form method="POST" action="{{ route('admin.products.toggle', $product) }}">
                                        @csrf @method('PATCH')
                                        <button class="px-3 py-1.5 bg-slate-100 text-slate-700 text-xs font-bold rounded-lg hover:bg-slate-200 transition">{{ $product->is_available ? 'Masquer' : 'Activer' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.products.featured', $product) }}">
                                        @csrf @method('PATCH')
                                        <button class="px-3 py-1.5 bg-amber-50 text-amber-700 text-xs font-bold rounded-lg hover:bg-amber-100 transition">{{ $product->is_featured ? 'Retirer' : 'Mettre en avant' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Supprimer ce produit ?');">
                                        @csrf @method('DELETE')
                                        <button class="px-3 py-1.5 bg-red-50 text-red-600 text-xs font-bold rounded-lg hover:bg-red-100 transition">Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-slate-100">{{ $products->links() }}</div>
    @endif
</div>
@endsection
