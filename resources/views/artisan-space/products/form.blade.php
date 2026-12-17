<x-app-layout>
<x-slot name="header">
    <div class="flex items-center justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-dokun-gold">Ma boutique</p>
            <h1 class="font-serif text-3xl text-dokun-green">{{ $product->exists ? 'Modifier le produit' : 'Nouveau produit' }}</h1>
        </div>
        <a href="{{ route('artisan-space.products.index') }}" class="border border-black/10 bg-white px-4 py-2.5 rounded-xl font-bold text-sm hover:border-dokun-green transition">Retour</a>
    </div>
</x-slot>

@php
    $action = $product->exists ? route('artisan-space.products.update', $product) : route('artisan-space.products.store');
    $available = old('is_available', $product->exists ? (int) $product->is_available : 1);
@endphp

<div class="py-8 bg-dokun-ivory dark:bg-[#17201D] min-h-[60vh]">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="bg-white rounded-3xl border border-black/5 p-6 md:p-8">
            @if($errors->any())
                <div class="mb-5 bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 text-sm">
                    <p class="font-bold mb-1">Merci de corriger les champs suivants :</p>
                    <ul class="list-disc pl-5 space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-5">
                @csrf
                @if($product->exists)
                    @method('PUT')
                @endif

                <div>
                    <label class="block text-sm font-bold text-dokun-charcoal mb-1.5">Nom du produit *</label>
                    <input type="text" name="name" value="{{ old('name', $product->name) }}" required
                        class="w-full rounded-xl border border-black/10 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-dokun-green">
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-dokun-charcoal mb-1.5">Catégorie</label>
                        <input type="text" name="category" value="{{ old('category', $product->category) }}" placeholder="Poterie, Tissus, Bijoux..."
                            class="w-full rounded-xl border border-black/10 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-dokun-green">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-dokun-charcoal mb-1.5">Prix (FCFA) *</label>
                        <input type="number" name="price" min="1" step="1" value="{{ old('price', $product->price) }}" required
                            class="w-full rounded-xl border border-black/10 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-dokun-green">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold text-dokun-charcoal mb-1.5">Description *</label>
                    <textarea name="description" rows="5" required
                        class="w-full rounded-xl border border-black/10 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-dokun-green">{{ old('description', $product->description) }}</textarea>
                </div>

                <div>
                    <label class="block text-sm font-bold text-dokun-charcoal mb-1.5">Stock disponible</label>
                    <input type="number" name="stock" min="0" value="{{ old('stock', $product->stock) }}" placeholder="Laisser vide pour illimité"
                        class="w-full rounded-xl border border-black/10 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-dokun-green">
                    <p class="text-xs text-dokun-charcoal/50 mt-1">Déduit automatiquement à chaque commande payée.</p>
                </div>

                <div>
                    <label class="block text-sm font-bold text-dokun-charcoal mb-1.5">Photo du produit</label>
                    @if($product->exists && $product->image_path)
                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-28 h-28 rounded-xl object-cover mb-3 border border-black/10">
                    @endif
                    <input type="file" name="image" accept="image/*"
                        class="block w-full text-sm text-dokun-charcoal/70 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:bg-dokun-green file:text-white file:font-bold file:text-sm hover:file:bg-emerald-900">
                    <p class="text-xs text-dokun-charcoal/50 mt-1">JPG, PNG ou WebP — 5 Mo maximum.</p>
                </div>

                <div class="flex flex-wrap gap-6 pt-2">
                    <input type="hidden" name="is_available" value="0">
                    <label class="inline-flex items-center gap-2 text-sm font-bold">
                        <input type="checkbox" name="is_available" value="1" @checked($available)
                            class="rounded border-black/20 text-dokun-green focus:ring-dokun-green">
                        Visible dans la boutique
                    </label>
                    <input type="hidden" name="is_featured" value="0">
                    <label class="inline-flex items-center gap-2 text-sm font-bold">
                        <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', (int) $product->is_featured))
                            class="rounded border-black/20 text-dokun-gold focus:ring-dokun-green">
                        Proposer comme coup de cœur
                    </label>
                </div>

                <div class="flex flex-wrap gap-3 pt-3">
                    <button type="submit" class="bg-dokun-green text-white px-6 py-3 rounded-xl font-bold text-sm hover:bg-emerald-900 transition">
                        {{ $product->exists ? 'Enregistrer les modifications' : 'Publier le produit' }}
                    </button>
                    <a href="{{ route('artisan-space.products.index') }}" class="border border-black/10 px-6 py-3 rounded-xl font-bold text-sm hover:bg-dokun-ivory transition">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
</x-app-layout>
