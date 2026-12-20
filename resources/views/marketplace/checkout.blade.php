<x-app-layout title="Commander — Marché ƉƆKUN">
<div class="pt-24 pb-16 bg-dokun-ivory dark:bg-[#17201D]">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <a href="{{ route('marketplace.show', $product) }}" class="text-sm font-bold text-dokun-green hover:underline">&larr; Retour au produit</a>
        <h1 class="font-serif text-3xl md:text-4xl text-dokun-green mt-3 mb-8">Finaliser ma commande</h1>

        <div class="grid lg:grid-cols-5 gap-8">
            <div class="lg:col-span-3 bg-white rounded-3xl border border-black/5 p-6 md:p-8"
                x-data="{ qty: {{ max(1, (int) old('quantity', 1)) }}, unit: {{ (float) $product->price }} }">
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

                <form method="POST" action="{{ route('marketplace.store', $product) }}" class="space-y-5">
                    @csrf
                    <input type="hidden" name="quantity" :value="qty">

                    <div>
                        <label class="block text-sm font-bold text-dokun-charcoal mb-1.5">Nom complet *</label>
                        <input type="text" name="customer_name" value="{{ old('customer_name', auth()->user()->name ?? '') }}" required
                            class="w-full rounded-xl border border-black/10 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-dokun-green">
                    </div>

                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-bold text-dokun-charcoal mb-1.5">Email *</label>
                            <input type="email" name="customer_email" value="{{ old('customer_email', auth()->user()->email ?? '') }}" required
                                class="w-full rounded-xl border border-black/10 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-dokun-green">
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-dokun-charcoal mb-1.5">Téléphone *</label>
                            <input type="text" name="customer_phone" value="{{ old('customer_phone', auth()->user()->phone ?? '') }}" required
                                placeholder="+229 97 00 00 00"
                                class="w-full rounded-xl border border-black/10 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-dokun-green">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-dokun-charcoal mb-1.5">Adresse de livraison *</label>
                        <textarea name="shipping_address" rows="3" required
                            class="w-full rounded-xl border border-black/10 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-dokun-green">{{ old('shipping_address') }}</textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-dokun-charcoal mb-1.5">Notes (optionnel)</label>
                        <textarea name="notes" rows="2"
                            class="w-full rounded-xl border border-black/10 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-dokun-green">{{ old('notes') }}</textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-dokun-charcoal mb-1.5">Quantité</label>
                        <div class="inline-flex items-center rounded-xl border border-black/10 overflow-hidden">
                            <button type="button" @click="qty = Math.max(1, qty - 1)" class="w-11 h-11 text-lg font-bold hover:bg-black/5">−</button>
                            <span class="w-12 text-center font-bold" x-text="qty"></span>
                            <button type="button" @click="qty = Math.min({{ $product->stock ?? 20 }}, qty + 1)" class="w-11 h-11 text-lg font-bold hover:bg-black/5">+</button>
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-dokun-green text-white py-3.5 rounded-xl font-bold hover:bg-emerald-900 transition">
                        Continuer vers le paiement
                    </button>
                    <p class="text-xs text-dokun-charcoal/50 text-center">Vous serez redirigé vers la page de commande pour régler en ligne.</p>
                </form>
            </div>

            <aside class="lg:col-span-2">
                <div class="bg-white rounded-3xl border border-black/5 p-6 sticky top-28">
                    <h2 class="font-serif text-xl text-dokun-green mb-4">Récapitulatif</h2>
                    <div class="flex gap-4">
                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-20 h-20 rounded-xl object-cover bg-dokun-green/5">
                        <div class="min-w-0">
                            <p class="font-bold text-dokun-charcoal text-sm leading-snug">{{ $product->name }}</p>
                            <p class="text-xs text-dokun-charcoal/55 mt-1">{{ $product->artisan->professional_name ?? '' }}</p>
                            <p class="text-sm font-bold text-dokun-green mt-2">{{ number_format((float) $product->price, 0, ',', ' ') }} FCFA / unité</p>
                        </div>
                    </div>
                    <div class="border-t border-black/5 mt-5 pt-4 space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-dokun-charcoal/60">Sous-total</span>
                            <span class="font-bold" x-text="(qty * unit).toLocaleString('fr-FR') + ' FCFA'"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-dokun-charcoal/60">Livraison</span>
                            <span class="font-semibold text-dokun-charcoal/70">À convenir</span>
                        </div>
                        <div class="flex justify-between border-t border-black/5 pt-3 text-base">
                            <span class="font-bold">Total</span>
                            <span class="font-bold text-dokun-green" x-text="(qty * unit).toLocaleString('fr-FR') + ' FCFA'"></span>
                        </div>
                    </div>
                    <p class="text-[11px] text-dokun-charcoal/50 mt-4 leading-relaxed">En validant, vous acceptez que l'artisan prépare votre commande dès confirmation du paiement.</p>
                </div>
            </aside>
        </div>
    </div>
</div>
</x-app-layout>
