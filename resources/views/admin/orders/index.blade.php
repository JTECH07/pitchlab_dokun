@extends('admin.layouts.admin')

@section('title', 'Commandes — Marketplace')
@section('page-title', 'Commandes du marché')

@section('content')
<div class="flex gap-2 flex-wrap mb-5">
    @foreach([
        'all' => 'Toutes',
        'pending' => 'En attente',
        'paid' => 'Payées',
        'processing' => 'En préparation',
        'shipped' => 'Expédiées',
        'completed' => 'Livrées',
        'canceled' => 'Annulées',
        'refunded' => 'Remboursées',
    ] as $key => $label)
        <a href="{{ route('admin.orders.index', array_filter(['status' => $key, 'q' => request('q')])) }}"
            class="px-4 py-2 rounded-xl text-sm font-bold border transition-colors {{ request('status', 'all') === $key ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-300' }}">
            {{ $label }}
            <span class="ml-1 text-xs {{ request('status', 'all') === $key ? 'text-slate-300' : 'text-slate-400' }}">({{ $counts[$key] ?? 0 }})</span>
        </a>
    @endforeach
</div>

<form method="GET" action="{{ route('admin.orders.index') }}" class="flex flex-wrap gap-2 mb-6">
    @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Référence, client, téléphone..."
        class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm w-72 focus:outline-none focus:ring-2 focus:ring-dokun-green">
    <select name="payment_status" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
        <option value="">Tous paiements</option>
        @foreach(['pending' => 'En attente', 'paid' => 'Payé', 'failed' => 'Échoué', 'refunded' => 'Remboursé'] as $key => $label)
            <option value="{{ $key }}" @selected(request('payment_status') === $key)>{{ $label }}</option>
        @endforeach
    </select>
    <button class="bg-dokun-green text-white px-4 py-2.5 rounded-xl text-sm font-bold">Rechercher</button>
    <a href="{{ route('admin.orders.index') }}" class="px-4 py-2.5 rounded-xl text-sm font-bold text-slate-500 hover:bg-slate-100">Réinitialiser</a>
</form>

<div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
    @if($orders->isEmpty())
        <div class="text-center py-16 text-slate-400">
            <p class="font-semibold">Aucune commande trouvée.</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50 text-xs font-bold text-slate-500 uppercase tracking-wider">
                        <th class="text-left px-6 py-4">Référence</th>
                        <th class="text-left px-6 py-4">Client</th>
                        <th class="text-left px-6 py-4 hidden sm:table-cell">Date</th>
                        <th class="text-left px-6 py-4">Total</th>
                        <th class="text-left px-6 py-4">Statut</th>
                        <th class="text-left px-6 py-4">Paiement</th>
                        <th class="text-left px-6 py-4"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @foreach($orders as $order)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-4">
                                <p class="font-bold text-slate-900">{{ $order->reference }}</p>
                                <p class="text-xs text-slate-400">{{ $order->items_count }} article(s)</p>
                            </td>
                            <td class="px-6 py-4">
                                <p class="font-semibold text-slate-700">{{ $order->customer_name }}</p>
                                <p class="text-xs text-slate-400">{{ $order->customer_phone }}</p>
                            </td>
                            <td class="px-6 py-4 hidden sm:table-cell text-sm text-slate-500">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-6 py-4 font-bold text-slate-800 whitespace-nowrap">{{ number_format((float) $order->total_amount, 0, ',', ' ') }} FCFA</td>
                            <td class="px-6 py-4">
                                @php
                                    $statusClasses = [
                                        'pending' => 'bg-amber-100 text-amber-700',
                                        'paid' => 'bg-emerald-100 text-emerald-700',
                                        'processing' => 'bg-blue-100 text-blue-700',
                                        'shipped' => 'bg-indigo-100 text-indigo-700',
                                        'completed' => 'bg-emerald-100 text-emerald-700',
                                        'canceled' => 'bg-red-100 text-red-700',
                                        'refunded' => 'bg-slate-100 text-slate-600',
                                    ];
                                @endphp
                                <span class="px-3 py-1 rounded-full text-xs font-bold {{ $statusClasses[$order->status] ?? 'bg-slate-100 text-slate-600' }}">
                                    {{ $order->status_label }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="text-xs font-bold {{ $order->payment_status === 'paid' ? 'text-emerald-600' : ($order->payment_status === 'failed' ? 'text-red-600' : 'text-slate-500') }}">
                                    {{ $order->payment_status_label }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('admin.orders.show', $order) }}" class="px-3 py-1.5 bg-dokun-green/10 text-dokun-green text-xs font-bold rounded-lg hover:bg-dokun-green/20 transition">Détails</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-slate-100">{{ $orders->links() }}</div>
    @endif
</div>
@endsection
