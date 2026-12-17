<x-app-layout>
<x-slot name="header">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-dokun-gold">Ma boutique</p>
            <h1 class="font-serif text-3xl text-dokun-green">Commandes reçues</h1>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('artisan-space.index') }}" class="border border-black/10 bg-white px-4 py-2.5 rounded-xl font-bold text-sm hover:border-dokun-green transition">Tableau de bord</a>
            <a href="{{ route('artisan-space.products.index') }}" class="border border-black/10 bg-white px-4 py-2.5 rounded-xl font-bold text-sm hover:border-dokun-green transition">Ma boutique</a>
        </div>
    </div>
</x-slot>

<div class="py-8 bg-dokun-ivory dark:bg-[#17201D] min-h-[60vh]">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        @if(session('success'))
            <div class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-4 font-semibold text-sm">{{ session('success') }}</div>
        @endif

        @if($items->isEmpty())
            <div class="bg-white rounded-3xl p-12 text-center border border-black/5">
                <h2 class="font-serif text-2xl text-dokun-green">Aucune commande pour le moment</h2>
                <p class="text-dokun-charcoal/60 mt-2">Dès qu'un visiteur achète l'une de vos créations, la commande apparaîtra ici.</p>
            </div>
        @else
            <div class="bg-white rounded-2xl border border-black/5 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-dokun-ivory/70 border-b border-black/5 text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50">
                            <tr>
                                <th class="text-left px-5 py-4">Commande</th>
                                <th class="text-left px-5 py-4">Produit</th>
                                <th class="text-left px-5 py-4 hidden md:table-cell">Client</th>
                                <th class="text-right px-5 py-4">Part artisan</th>
                                <th class="text-left px-5 py-4">Statut</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/5">
                            @foreach($items as $item)
                                <tr class="hover:bg-dokun-ivory/40 transition">
                                    <td class="px-5 py-4 align-top">
                                        <p class="font-bold text-dokun-charcoal">{{ $item->order->reference ?? '—' }}</p>
                                        <p class="text-xs text-dokun-charcoal/50 mt-0.5">{{ $item->created_at->format('d/m/Y H:i') }}</p>
                                        <span class="inline-block mt-1 text-[10px] font-bold uppercase px-2 py-0.5 rounded-full {{ ($item->order->payment_status ?? '') === 'paid' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                            {{ $item->order->payment_status_label ?? '—' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 align-top">
                                        <p class="font-semibold text-dokun-charcoal">{{ $item->product_name }}</p>
                                        <p class="text-xs text-dokun-charcoal/55">{{ $item->quantity }} × {{ number_format((float) $item->unit_price, 0, ',', ' ') }} FCFA</p>
                                    </td>
                                    <td class="px-5 py-4 align-top hidden md:table-cell">
                                        <p class="font-semibold text-dokun-charcoal">{{ $item->order->customer_name ?? '—' }}</p>
                                        <p class="text-xs text-dokun-charcoal/55">{{ $item->order->customer_phone ?? '' }}</p>
                                        <p class="text-xs text-dokun-charcoal/55 max-w-[220px] whitespace-pre-line mt-1">{{ $item->order->shipping_address ?? '' }}</p>
                                    </td>
                                    <td class="px-5 py-4 align-top text-right font-bold text-dokun-green whitespace-nowrap">
                                        {{ number_format((float) $item->artisan_amount, 0, ',', ' ') }} FCFA
                                    </td>
                                    <td class="px-5 py-4 align-top">
                                        <form method="POST" action="{{ route('artisan-space.orders.item', $item) }}" class="flex items-center gap-2">
                                            @csrf @method('PATCH')
                                            <select name="status" class="rounded-lg border border-black/10 px-2 py-1.5 text-xs font-semibold">
                                                @foreach(['pending' => 'En attente', 'preparing' => 'En préparation', 'shipped' => 'Expédiée', 'delivered' => 'Livrée', 'canceled' => 'Annulée'] as $key => $label)
                                                    <option value="{{ $key }}" @selected($item->status === $key)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                            <button class="bg-dokun-green text-white px-2.5 py-1.5 rounded-lg text-xs font-bold hover:bg-emerald-900 transition">OK</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-black/5">{{ $items->links() }}</div>
            </div>
        @endif
    </div>
</div>
</x-app-layout>
