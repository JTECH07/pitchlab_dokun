<x-app-layout :title="$product->name . ' — Marché ƉƆKUN'">
<div class="pt-24 pb-16 bg-dokun-ivory dark:bg-[#17201D]">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <nav class="text-xs font-semibold text-dokun-charcoal/50 mb-6 flex items-center gap-2 flex-wrap">
            <a href="{{ route('marketplace.index') }}" class="hover:text-dokun-green">Marché</a>
            <span>/</span>
            @if($product->category)
                <a href="{{ route('marketplace.index', ['category' => $product->category]) }}" class="hover:text-dokun-green">{{ $product->category }}</a>
                <span>/</span>
            @endif
            <span class="text-dokun-charcoal/80">{{ $product->name }}</span>
        </nav>

        <div class="grid lg:grid-cols-2 gap-10">
            <div class="bg-white rounded-3xl overflow-hidden border border-black/5 shadow-sm">
                <div class="aspect-square bg-dokun-green/5">
                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                </div>
            </div>

            <div>
                @if($product->category)
                    <span class="text-xs font-bold uppercase tracking-wider text-dokun-gold">{{ $product->category }}</span>
                @endif
                <h1 class="font-serif text-4xl text-dokun-green mt-2">{{ $product->name }}</h1>

                <div class="mt-4 flex items-center gap-3">
                    <span class="font-bold text-2xl text-dokun-charcoal">{{ number_format((float) $product->price, 0, ',', ' ') }} FCFA</span>
                    @if($product->is_in_stock)
                        <span class="bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold px-3 py-1 rounded-full">En stock</span>
                    @else
                        <span class="bg-red-50 text-red-700 border border-red-200 text-xs font-bold px-3 py-1 rounded-full">Épuisé</span>
                    @endif
                </div>

                @if($product->stock !== null && $product->is_in_stock)
                    <p class="text-xs text-dokun-charcoal/55 mt-2">{{ $product->stock }} article(s) disponible(s)</p>
                @endif

                <div class="prose prose-sm max-w-none mt-6 text-dokun-charcoal/75 leading-relaxed">
                    {!! nl2br(e($product->description)) !!}
                </div>

                @if($product->artisan)
                    <div class="mt-7 bg-white rounded-2xl border border-black/5 p-5 flex items-center gap-4">
                        <img src="{{ $product->artisan->image_url ?? asset('images/default-artisan.png') }}" alt="{{ $product->artisan->professional_name }}"
                            class="w-14 h-14 rounded-xl object-cover">
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-bold uppercase tracking-wider text-dokun-charcoal/45">Créé par</p>
                            <p class="font-bold text-dokun-charcoal truncate">{{ $product->artisan->professional_name ?: $product->artisan->first_name.' '.$product->artisan->last_name }}</p>
                        </div>
                        <a href="{{ route('artisans.show', $product->artisan) }}" class="text-xs font-bold text-dokun-green hover:underline">Voir l'atelier</a>
                    </div>
                @endif

                <div class="mt-7 flex flex-wrap gap-3">
                    @if($product->is_in_stock)
                        <a href="{{ route('marketplace.checkout', $product) }}" class="bg-dokun-green text-white px-7 py-3.5 rounded-xl font-bold hover:bg-emerald-900 transition">Commander</a>
                    @else
                        <span class="bg-dokun-charcoal/10 text-dokun-charcoal/50 px-7 py-3.5 rounded-xl font-bold">Indisponible</span>
                    @endif
                    <a href="{{ route('marketplace.index') }}" class="border border-black/10 px-6 py-3.5 rounded-xl font-bold text-sm hover:bg-white transition">Retour au marché</a>
                </div>

                <p class="text-xs text-dokun-charcoal/50 mt-5">Paiement sécurisé par notre passerelle partenaire (Mobile Money / carte bancaire). Livraison organisée avec l'artisan.</p>
            </div>
        </div>

        @if($related->isNotEmpty())
            <section class="mt-16">
                <h2 class="font-serif text-2xl text-dokun-green mb-6">Vous aimerez aussi</h2>
                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    @foreach($related as $item)
                        <a href="{{ route('marketplace.show', $item) }}" class="bg-white rounded-2xl overflow-hidden border border-black/5 hover:shadow-lg transition group">
                            <div class="aspect-[4/3] overflow-hidden bg-dokun-green/5">
                                <img src="{{ $item->image_url }}" alt="{{ $item->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            </div>
                            <div class="p-4">
                                <h3 class="font-bold text-sm text-dokun-charcoal truncate">{{ $item->name }}</h3>
                                <p class="font-bold text-dokun-green text-sm mt-1">{{ number_format((float) $item->price, 0, ',', ' ') }} FCFA</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</div>
</x-app-layout>
