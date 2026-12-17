@extends('admin.layouts.admin')

@section('title', 'Commande ' . $order->reference)
@section('page-title', 'Commande ' . $order->reference)

@section('content')
<div class="mb-5">
    <a href="{{ route('admin.orders.index') }}" class="text-sm font-bold text-dokun-green hover:underline">&larr; Retour aux commandes</a>
</div>

<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
            <div class="flex flex-wrap items-start justify-between gap-4 mb-5">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Commande</p>
                    <p class="font-serif text-2xl text-dokun-green">{{ $order->reference }}</p>
                    <p class="text-xs text-slate-400 mt-1">Créée le {{ $order->created_at->format('d/m/Y à H:i') }}</p>
                </div>
                <div class="flex flex-col items-end gap-1.5">
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700">{{ $order->status_label }}</span>
                    <span class="px-3 py-1 rounded-full text-xs font-bold {{ $order->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-700' : ($order->payment_status === 'failed' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') }}">
                        Paiement : {{ $order->payment_status_label }}
                    </span>
                    @if($order->fedapay_transaction_id)
                        <span class="text-[11px] text-slate-400">Transaction : {{ $order->fedapay_transaction_id }}</span>
                    @endif
                    @if($order->paid_at)
                        <span class="text-[11px] text-slate-400">Payée le {{ $order->paid_at->format('d/m/Y H:i') }}</span>
                    @endif
                </div>
            </div>

            <h3 class="font-bold text-slate-800 mb-3">Articles</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-xs font-bold text-slate-400 uppercase tracking-wider">
                        <tr class="border-b border-slate-100">
                            <th class="text-left py-3">Produit</th>
                            <th class="text-left py-3">Artisan</th>
                            <th class="text-right py-3">Qté</th>
                            <th class="text-right py-3">Total</th>
                            <th class="text-right py-3">Commission</th>
                            <th class="text-right py-3">Part artisan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @foreach($order->items as $item)
                            <tr>
                                <td class="py-3 font-semibold text-slate-800">{{ $item->product_name }}</td>
                                <td class="py-3 text-slate-500">{{ $item->artisan->professional_name ?? (($item->artisan->first_name ?? '').' '.($item->artisan->last_name ?? '')) }}</td>
                                <td class="py-3 text-right">{{ $item->quantity }}</td>
                                <td class="py-3 text-right font-semibold">{{ number_format((float) $item->line_total, 0, ',', ' ') }}</td>
                                <td class="py-3 text-right text-amber-600">{{ number_format((float) $item->commission_amount, 0, ',', ' ') }}</td>
                                <td class="py-3 text-right font-bold text-dokun-green">{{ number_format((float) $item->artisan_amount, 0, ',', ' ') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-100 mt-4 pt-4 ml-auto max-w-xs space-y-1.5 text-sm">
                <div class="flex justify-between"><span class="text-slate-500">Sous-total</span><span class="font-semibold">{{ number_format((float) $order->subtotal, 0, ',', ' ') }} FCFA</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Commission ƉƆKUN</span><span class="font-semibold text-amber-600">{{ number_format((float) $order->commission_amount, 0, ',', ' ') }} FCFA</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Part artisans</span><span class="font-semibold text-dokun-green">{{ number_format((float) $order->artisan_total, 0, ',', ' ') }} FCFA</span></div>
                <div class="flex justify-between border-t border-slate-100 pt-2 text-base font-bold"><span>Total payé</span><span>{{ number_format((float) $order->total_amount, 0, ',', ' ') }} FCFA</span></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
            <h3 class="font-bold text-slate-800 mb-4">Reversements artisans</h3>
            @if($order->payouts->isEmpty())
                <p class="text-sm text-slate-400">Aucun reversement (commande non payée).</p>
            @else
                <table class="w-full text-sm">
                    <thead class="text-xs font-bold text-slate-400 uppercase tracking-wider">
                        <tr class="border-b border-slate-100">
                            <th class="text-left py-3">Référence</th>
                            <th class="text-left py-3">Artisan</th>
                            <th class="text-right py-3">Montant</th>
                            <th class="text-left py-3">Statut</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @foreach($order->payouts as $payout)
                            <tr>
                                <td class="py-3 font-semibold">{{ $payout->reference }}</td>
                                <td class="py-3 text-slate-600">{{ $payout->artisan->professional_name ?? (($payout->artisan->first_name ?? '').' '.($payout->artisan->last_name ?? '')) }}</td>
                                <td class="py-3 text-right font-bold text-dokun-green">{{ number_format((float) $payout->amount, 0, ',', ' ') }} FCFA</td>
                                <td class="py-3">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600">{{ $payout->status }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    <div class="space-y-6">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
            <h3 class="font-bold text-slate-800 mb-3">Mettre à jour le statut</h3>
            <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="space-y-3">
                @csrf @method('PATCH')
                <select name="status" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                    @foreach(['pending' => 'En attente', 'paid' => 'Payée', 'processing' => 'En préparation', 'shipped' => 'Expédiée', 'completed' => 'Livrée', 'canceled' => 'Annulée', 'refunded' => 'Remboursée'] as $key => $label)
                        <option value="{{ $key }}" @selected($order->status === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="w-full bg-dokun-green text-white px-4 py-2.5 rounded-xl text-sm font-bold hover:bg-emerald-900 transition">Enregistrer</button>
                <p class="text-[11px] text-slate-400">« Remboursée » annule aussi les reversements en attente.</p>
            </form>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
            <h3 class="font-bold text-slate-800 mb-3">Client</h3>
            <p class="font-semibold text-slate-800">{{ $order->customer_name }}</p>
            <p class="text-sm text-slate-500 mt-1">{{ $order->customer_email }}</p>
            <p class="text-sm text-slate-500">{{ $order->customer_phone }}</p>
            <p class="text-sm text-slate-600 mt-3 whitespace-pre-line">{{ $order->shipping_address }}</p>
            @if($order->notes)
                <p class="text-xs text-slate-500 mt-3"><span class="font-bold">Notes :</span> {{ $order->notes }}</p>
            @endif
            @if($order->user)
                <p class="text-xs text-slate-400 mt-3">Compte : {{ $order->user->email }}</p>
            @endif
        </div>
    </div>
</div>
@endsection
