<x-app-layout title="Marché ƉƆKUN — Artisanat de Porto-Novo">
<div class="pt-24 pb-16 bg-dokun-ivory dark:bg-[#17201D]">
    <!-- Hero -->
    <section class="bg-dokun-green text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16">
            <span class="text-dokun-gold text-xs font-bold tracking-[0.2em] uppercase">Le marché des créateurs</span>
            <h1 class="font-serif text-4xl md:text-5xl mt-3">Achetez l'authentique,<br>soutenez les artisans béninois.</h1>
            <p class="text-white/70 mt-4 max-w-2xl">Poterie, tissus, bijoux, sculptures et savoir-faire locaux, expédiés depuis les ateliers du Bénin.</p>

            <form method="GET" action="{{ route('marketplace.index') }}" class="mt-8 grid sm:grid-cols-2 lg:grid-cols-5 gap-3 bg-white/10 border border-white/15 rounded-2xl p-3 backdrop-blur">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Rechercher un produit, une matière..."
                    class="lg:col-span-2 bg-white/90 text-dokun-charcoal rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-dokun-gold">
                <select name="category" class="bg-white/90 text-dokun-charcoal rounded-xl px-4 py-3 text-sm">
                    <option value="">Toutes les catégories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>
                    @endforeach
                </select>
                <select name="artisan" class="bg-white/90 text-dokun-charcoal rounded-xl px-4 py-3 text-sm">
                    <option value="">Tous les artisans</option>
                    @foreach($artisans as $artisan)
                        <option value="{{ $artisan->id }}" @selected((string) request('artisan') === (string) $artisan->id)>
                            {{ $artisan->professional_name ?: $artisan->first_name.' '.$artisan->last_name }}
                        </option>
                    @endforeach
                </select>
                <button class="bg-dokun-gold hover:bg-amber-600 text-white rounded-xl px-5 py-3 font-bold text-sm transition">Rechercher</button>
            </form>
        </div>
    </section>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <!-- Filters row -->
        <div class="flex flex-wrap items-center justify-between gap-4 mb-8">
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('marketplace.index') }}"
                    class="px-4 py-2 rounded-full text-sm font-bold border transition {{ !request('category') ? 'bg-dokun-green text-white border-dokun-green' : 'bg-white text-dokun-charcoal/70 border-black/10 hover:border-dokun-green' }}">
                    Tout
                </a>
                @foreach($categories as $cat)
                    <a href="{{ route('marketplace.index', array_merge(request()->except('category', 'page'), ['category' => $cat])) }}"
                        class="px-4 py-2 rounded-full text-sm font-bold border transition {{ request('category') === $cat ? 'bg-dokun-green text-white border-dokun-green' : 'bg-white text-dokun-charcoal/70 border-black/10 hover:border-dokun-green' }}">
                        {{ $cat }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('marketplace.index') }}" class="flex items-center gap-2">
                @foreach(request()->except('sort', 'page') as $key => $val)
                    @if(!is_array($val))
                        <input type="hidden" name="{{ $key }}" value="{{ $val }}">
                    @endif
                @endforeach
                <label class="text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50">Trier</label>
                <select name="sort" onchange="this.form.submit()" class="bg-white border border-black/10 rounded-xl px-3 py-2 text-sm font-semibold">
                    <option value="newest" @selected(request('sort', 'newest') === 'newest')>Nouveautés</option>
                    <option value="price_asc" @selected(request('sort') === 'price_asc')>Prix croissant</option>
                    <option value="price_desc" @selected(request('sort') === 'price_desc')>Prix décroissant</option>
                    <option value="name" @selected(request('sort') === 'name')>Nom (A-Z)</option>
                </select>
            </form>
        </div>

        @if($products->isEmpty())
            <div class="bg-white rounded-3xl p-14 text-center border border-black/5">
                <div class="w-16 h-16 mx-auto rounded-2xl bg-dokun-green/10 text-dokun-green flex items-center justify-center text-2xl font-serif">Ɖ</div>
                <h2 class="font-serif text-2xl text-dokun-green mt-5">Aucun produit trouvé</h2>
                <p class="text-dokun-charcoal/60 mt-2">Essayez d'élargir votre recherche ou de changer de catégorie.</p>
                <a href="{{ route('marketplace.index') }}" class="inline-block mt-6 bg-dokun-green text-white px-5 py-2.5 rounded-xl font-bold text-sm">Voir tous les produits</a>
            </div>
        @else
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                @foreach($products as $product)
                    <article class="group bg-white rounded-3xl overflow-hidden border border-black/5 shadow-sm hover:shadow-xl transition-all duration-300 flex flex-col">
                        <a href="{{ route('marketplace.show', $product) }}" class="relative block aspect-[4/3] overflow-hidden bg-dokun-green/5">
                            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            @if($product->is_featured)
                                <span class="absolute top-3 left-3 bg-dokun-gold text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full">Coup de cœur</span>
                            @endif
                            @if(!$product->is_in_stock)
                                <span class="absolute inset-0 bg-black/50 flex items-center justify-center text-white font-bold text-sm">Épuisé</span>
                            @endif
                        </a>
                        <div class="p-4 flex flex-col flex-1">
                            @if($product->category)
                                <span class="text-[10px] font-bold uppercase tracking-wider text-dokun-gold">{{ $product->category }}</span>
                            @endif
                            <h3 class="font-serif text-lg text-dokun-charcoal leading-snug mt-1">
                                <a href="{{ route('marketplace.show', $product) }}" class="hover:text-dokun-green transition">{{ $product->name }}</a>
                            </h3>
                            <p class="text-xs text-dokun-charcoal/55 mt-1 mb-3">
                                Par {{ $product->artisan->professional_name ?? (($product->artisan->first_name ?? '').' '.($product->artisan->last_name ?? '')) }}
                            </p>
                            <div class="mt-auto flex items-center justify-between gap-2 pt-3 border-t border-black/5">
                                <span class="font-bold text-dokun-green">{{ number_format((float) $product->price, 0, ',', ' ') }} <span class="text-xs">FCFA</span></span>
                                @if($product->is_in_stock)
                                    <a href="{{ route('marketplace.checkout', $product) }}" class="bg-dokun-green text-white px-3 py-2 rounded-xl text-xs font-bold hover:bg-emerald-900 transition">Commander</a>
                                @else
                                    <span class="text-xs font-bold text-dokun-charcoal/40">Indisponible</span>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-10">
                {{ $products->links() }}
            </div>
        @endif
    </div>
</div>
</x-app-layout>
