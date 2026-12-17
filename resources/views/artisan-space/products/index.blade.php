<x-app-layout>
<x-slot name="header">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-dokun-gold">Mon atelier</p>
            <h1 class="font-serif text-3xl text-dokun-green">Ma boutique</h1>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('artisan-space.index') }}" class="border border-black/10 bg-white px-4 py-2.5 rounded-xl font-bold text-sm hover:border-dokun-green transition">Tableau de bord</a>
            <a href="{{ route('artisan-space.orders') }}" class="border border-black/10 bg-white px-4 py-2.5 rounded-xl font-bold text-sm hover:border-dokun-green transition">Commandes</a>
            <a href="{{ route('artisan-space.products.create') }}" class="bg-dokun-green text-white px-4 py-2.5 rounded-xl font-bold text-sm hover:bg-emerald-900 transition">+ Nouveau produit</a>
        </div>
    </div>
</x-slot>

<div class="py-8 bg-dokun-ivory dark:bg-[#17201D] min-h-[60vh]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @if(session('success'))
            <div class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-4 font-semibold text-sm">{{ session('success') }}</div>
        @endif

        <div class="grid sm:grid-cols-4 gap-4 mb-8">
            <div class="bg-white rounded-2xl p-5 border border-black/5">
                <p class="text-xs font-bold uppercase tracking-wider text-dokun-charcoal/45">Produits</p>
                <p class="font-serif text-3xl text-dokun-green mt-2">{{ $stats['products'] }}</p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-black/5">
                <p class="text-xs font-bold uppercase tracking-wider text-dokun-charcoal/45">En ligne</p>
                <p class="font-serif text-3xl text-dokun-green mt-2">{{ $stats['available'] }}</p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-black/5">
                <p class="text-xs font-bold uppercase tracking-wider text-dokun-charcoal/45">Commandes payées</p>
                <p class="font-serif text-3xl text-dokun-green mt-2">{{ $stats['orders'] }}</p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-black/5">
                <p class="text-xs font-bold uppercase tracking-wider text-dokun-charcoal/45">Revenus (part artisan)</p>
                <p class="font-serif text-3xl text-dokun-green mt-2">{{ number_format($stats['revenue'], 0, ',', ' ') }} <span class="text-sm">FCFA</span></p>
            </div>
        </div>

        @if($products->isEmpty())
            <div class="bg-white rounded-3xl p-12 text-center border border-black/5">
                <h2 class="font-serif text-2xl text-dokun-green">Votre boutique est encore vide</h2>
                <p class="text-dokun-charcoal/60 mt-2">Ajoutez vos créations pour les proposer sur le marché ƉƆKUN.</p>
                <a href="{{ route('artisan-space.products.create') }}" class="inline-block mt-6 bg-dokun-green text-white px-6 py-3 rounded-xl font-bold text-sm">Créer mon premier produit</a>
            </div>
        @else
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach($products as $product)
                    <article class="bg-white rounded-2xl border border-black/5 overflow-hidden flex flex-col">
                        <div class="relative aspect-[4/3] bg-dokun-green/5 overflow-hidden">
                            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                            @if(!$product->is_available)
                                <span class="absolute top-2 left-2 bg-dokun-charcoal text-white text-[10px] font-bold uppercase px-2 py-1 rounded-full">Masqué</span>
                            @elseif(!$product->is_in_stock)
                                <span class="absolute top-2 left-2 bg-red-600 text-white text-[10px] font-bold uppercase px-2 py-1 rounded-full">Épuisé</span>
                            @endif
                            @if($product->is_featured)
                                <span class="absolute top-2 right-2 bg-dokun-gold text-white text-[10px] font-bold uppercase px-2 py-1 rounded-full">Coup de cœur</span>
                            @endif
                        </div>
                        <div class="p-4 flex-1 flex flex-col">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-dokun-gold">{{ $product->category ?: 'Sans catégorie' }}</p>
                            <h3 class="font-serif text-lg text-dokun-charcoal mt-1 leading-snug">{{ $product->name }}</h3>
                            <p class="text-sm font-bold text-dokun-green mt-2">{{ number_format((float) $product->price, 0, ',', ' ') }} FCFA</p>
                            <p class="text-xs text-dokun-charcoal/50 mt-1">Stock : {{ $product->stock === null ? 'illimité' : $product->stock }}</p>
                            <div class="mt-4 pt-3 border-t border-black/5 flex flex-wrap gap-2">
                                <a href="{{ route('artisan-space.products.edit', $product) }}" class="px-3 py-1.5 rounded-lg bg-dokun-green/10 text-dokun-green text-xs font-bold hover:bg-dokun-green/20 transition">Modifier</a>
                                <form method="POST" action="{{ route('artisan-space.products.toggle', $product) }}">
                                    @csrf @method('PATCH')
                                    <button class="px-3 py-1.5 rounded-lg bg-dokun-gold/15 text-amber-700 text-xs font-bold hover:bg-dokun-gold/25 transition">
                                        {{ $product->is_available ? 'Masquer' : 'Publier' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('artisan-space.products.destroy', $product) }}" onsubmit="return confirm('Supprimer ce produit ?');">
                                    @csrf @method('DELETE')
                                    <button class="px-3 py-1.5 rounded-lg bg-red-50 text-red-600 text-xs font-bold hover:bg-red-100 transition">Supprimer</button>
                                </form>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-8">{{ $products->links() }}</div>
        @endif
    </div>
</div>
</x-app-layout>
