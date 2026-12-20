<x-app-layout title="Ma commande — Marché ƉƆKUN">
<div class="pt-24 pb-16 bg-dokun-ivory dark:bg-[#17201D]">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        @if(session('success'))
            <div class="mb-5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-4 font-semibold text-sm">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="mb-5 bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 font-semibold text-sm">{{ session('error') }}</div>
        @endif
        @if(session('info'))
            <div class="mb-5 bg-blue-50 border border-blue-200 text-blue-700 rounded-xl p-4 font-semibold text-sm">{{ session('info') }}</div>
        @endif

        <div class="flex flex-wrap items-start justify-between gap-4 mb-6">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-dokun-gold">Commande</p>
                <h1 class="font-serif text-3xl text-dokun-green mt-1">{{ $order->reference }}</h1>
                <p class="text-sm text-dokun-charcoal/55 mt-1">Passée le {{ $order->created_at->format('d/m/Y à H:i') }}</p>
            </div>
            <div class="flex flex-col items-end gap-2">
                <span class="px-3 py-1.5 rounded-full text-xs font-bold
                    {{ $order->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-700' : ($order->payment_status === 'failed' ? 'bg-red-100 text-red-700' : ($order->payment_status === 'refunded' ? 'bg-blue-100 text-blue-700' : 'bg-amber-100 text-amber-700')) }}">
                    Paiement : {{ $order->payment_status_label }}
                </span>
                <span class="text-xs font-semibold text-dokun-charcoal/60">{{ $order->status_label }}</span>
            </div>
        </div>

        <div class="bg-white rounded-3xl border border-black/5 overflow-hidden">
            <div class="p-6 md:p-8">
                <h2 class="font-serif text-xl text-dokun-green mb-4">Articles commandés</h2>
                <div class="divide-y divide-black/5">
                    @foreach($order->items as $item)
                        <div class="py-4 flex gap-4 items-center">
                            @if($item->product)
                                <img src="{{ $item->product->image_url }}" alt="{{ $item->product_name }}" class="w-16 h-16 rounded-xl object-cover bg-dokun-green/5">
                            @endif
                            <div class="flex-1 min-w-0">
                                <p class="font-bold text-dokun-charcoal">{{ $item->product_name }}</p>
                                <p class="text-xs text-dokun-charcoal/55 mt-0.5">
                                    {{ $item->artisan->professional_name ?? (($item->artisan->first_name ?? '').' '.($item->artisan->last_name ?? '')) }}
                                </p>
                                <p class="text-xs text-dokun-charcoal/60 mt-1">{{ $item->quantity }} × {{ number_format((float) $item->unit_price, 0, ',', ' ') }} FCFA</p>
                            </div>
                            <p class="font-bold text-dokun-charcoal whitespace-nowrap">{{ number_format((float) $item->line_total, 0, ',', ' ') }} FCFA</p>
                        </div>
                    @endforeach
                </div>

                <div class="border-t border-black/5 mt-4 pt-4 space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-dokun-charcoal/60">Sous-total</span>
                        <span class="font-semibold">{{ number_format((float) $order->subtotal, 0, ',', ' ') }} FCFA</span>
                    </div>
                    <div class="flex justify-between text-base font-bold">
                        <span>Total à payer</span>
                        <span class="text-dokun-green">{{ number_format((float) $order->total_amount, 0, ',', ' ') }} FCFA</span>
                    </div>
                </div>
            </div>

            <div class="bg-dokun-ivory/60 border-t border-black/5 p-6 md:p-8 grid md:grid-cols-2 gap-6">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-2">Livraison</h3>
                    <p class="font-bold text-sm">{{ $order->customer_name }}</p>
                    <p class="text-sm text-dokun-charcoal/70 mt-1">{{ $order->customer_phone }}</p>
                    <p class="text-sm text-dokun-charcoal/70">{{ $order->customer_email }}</p>
                    <p class="text-sm text-dokun-charcoal/70 mt-2 whitespace-pre-line">{{ $order->shipping_address }}</p>
                </div>
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-2">Paiement</h3>
                    @if($order->payment_status === 'paid')
                        <p class="text-sm text-emerald-700 font-bold">Paiement confirmé le {{ $order->paid_at?->format('d/m/Y à H:i') }}</p>
                        <p class="text-xs text-dokun-charcoal/55 mt-1">Référence transaction : {{ $order->fedapay_transaction_id }}</p>
                        <p class="text-sm text-dokun-charcoal/70 mt-3">L'artisan prépare votre colis. Vous serez contacté pour la livraison.</p>
                    @elseif($order->status === 'canceled')
                        <p class="text-sm text-red-700 font-bold">Le paiement n'a pas abouti.</p>
                        <p class="text-sm text-dokun-charcoal/60 mt-1">Aucun montant ne vous a été débité. Vous pouvez relancer le paiement ci-dessous.</p>
                        <form method="POST" action="{{ route('marketplace.pay', $order->public_token) }}" class="mt-4">
                            @csrf
                            <button class="bg-dokun-green text-white px-6 py-3 rounded-xl font-bold text-sm hover:bg-emerald-900 transition">Réessayer le paiement</button>
                        </form>
                    @else
                        <p class="text-sm text-dokun-charcoal/80">Votre commande est enregistrée. Finalisez le paiement pour que l'artisan commence la préparation.</p>
                        <form method="POST" action="{{ route('marketplace.pay', $order->public_token) }}" class="mt-4">
                            @csrf
                            <button class="bg-dokun-gold hover:bg-amber-600 text-white px-6 py-3.5 rounded-xl font-bold text-sm transition">Payer maintenant</button>
                        </form>
                    @endif
                    @if($order->notes)
                        <p class="text-xs text-dokun-charcoal/55 mt-4"><span class="font-bold">Notes :</span> {{ $order->notes }}</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('marketplace.index') }}" class="border border-black/10 bg-white px-5 py-2.5 rounded-xl font-bold text-sm hover:border-dokun-green transition">Continuer mes achats</a>
            <a href="{{ route('home') }}" class="px-5 py-2.5 rounded-xl font-bold text-sm text-dokun-charcoal/60 hover:text-dokun-green transition">Retour à l'accueil</a>
        </div>
    </div>
</div>
</x-app-layout>
