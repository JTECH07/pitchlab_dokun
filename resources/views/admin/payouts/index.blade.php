@extends('admin.layouts.admin')

@section('title', 'Reversements — Marketplace')
@section('page-title', 'Reversements artisans')

@section('content')
<div class="grid sm:grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5">
        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">À reverser</p>
        <p class="font-serif text-2xl text-amber-600 mt-2">{{ number_format($stats['pending'], 0, ',', ' ') }} <span class="text-sm">FCFA</span></p>
    </div>
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5">
        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Déjà reversé</p>
        <p class="font-serif text-2xl text-emerald-600 mt-2">{{ number_format($stats['paid'], 0, ',', ' ') }} <span class="text-sm">FCFA</span></p>
    </div>
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5">
        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Commission totale</p>
        <p class="font-serif text-2xl text-dokun-green mt-2">{{ number_format($stats['commission'], 0, ',', ' ') }} <span class="text-sm">FCFA</span></p>
    </div>
</div>

<div class="flex gap-2 flex-wrap mb-5">
    <a href="{{ route('admin.payouts.index') }}" class="px-4 py-2 rounded-xl text-sm font-bold border {{ !request('status') ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200' }}">Tous</a>
    @foreach(['pending' => 'En attente', 'processing' => 'En cours', 'paid' => 'Payés', 'failed' => 'Échoués', 'canceled' => 'Annulés'] as $key => $label)
        <a href="{{ route('admin.payouts.index', ['status' => $key]) }}" class="px-4 py-2 rounded-xl text-sm font-bold border {{ request('status') === $key ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200' }}">{{ $label }}</a>
    @endforeach
</div>

<div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
    @if($payouts->isEmpty())
        <div class="text-center py-16 text-slate-400">
            <p class="font-semibold">Aucun reversement trouvé.</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50 text-xs font-bold text-slate-500 uppercase tracking-wider">
                        <th class="text-left px-6 py-4">Référence</th>
                        <th class="text-left px-6 py-4">Artisan</th>
                        <th class="text-left px-6 py-4 hidden sm:table-cell">Commande</th>
                        <th class="text-right px-6 py-4">Montant artisan</th>
                        <th class="text-right px-6 py-4 hidden md:table-cell">Commission</th>
                        <th class="text-left px-6 py-4">Statut</th>
                        <th class="text-left px-6 py-4">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @foreach($payouts as $payout)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-4">
                                <p class="font-bold text-slate-900">{{ $payout->reference }}</p>
                                <p class="text-xs text-slate-400">{{ $payout->created_at->format('d/m/Y H:i') }}</p>
                            </td>
                            <td class="px-6 py-4 text-sm text-slate-700 font-semibold">
                                {{ $payout->artisan->professional_name ?? (($payout->artisan->first_name ?? '').' '.($payout->artisan->last_name ?? '')) }}
                            </td>
                            <td class="px-6 py-4 hidden sm:table-cell">
                                @if($payout->order)
                                    <a href="{{ route('admin.orders.show', $payout->order) }}" class="text-sm font-bold text-dokun-green hover:underline">{{ $payout->order->reference }}</a>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right font-bold text-dokun-green whitespace-nowrap">{{ number_format((float) $payout->amount, 0, ',', ' ') }} FCFA</td>
                            <td class="px-6 py-4 text-right hidden md:table-cell text-sm text-amber-600">{{ number_format((float) $payout->commission_amount, 0, ',', ' ') }} FCFA</td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold
                                    {{ $payout->status === 'paid' ? 'bg-emerald-100 text-emerald-700' : ($payout->status === 'failed' || $payout->status === 'canceled' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') }}">
                                    {{ $payout->status }}
                                </span>
                                @if($payout->paid_at)
                                    <p class="text-[11px] text-slate-400 mt-1">{{ $payout->paid_at->format('d/m/Y') }}</p>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <form method="POST" action="{{ route('admin.payouts.status', $payout) }}" class="flex items-center gap-2">
                                    @csrf @method('PATCH')
                                    <select name="status" class="rounded-lg border border-slate-200 px-2 py-1.5 text-xs font-semibold">
                                        @foreach(['pending', 'processing', 'paid', 'failed', 'canceled'] as $st)
                                            <option value="{{ $st }}" @selected($payout->status === $st)>{{ $st }}</option>
                                        @endforeach
                                    </select>
                                    <button class="bg-dokun-green text-white px-2.5 py-1.5 rounded-lg text-xs font-bold">OK</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-slate-100">{{ $payouts->links() }}</div>
    @endif
</div>
@endsection
