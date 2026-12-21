@extends('admin.layouts.admin')

@section('title', 'Paramètres')
@section('page-title', 'Paramètres plateforme — commissions')

@section('content')
<div class="max-w-2xl mx-auto">
    <p class="text-sm text-slate-500 mb-6">
        Ces taux priment sur les variables d'environnement (<code>DOKUN_COMMISSION_*</code>) et s'appliquent
        aux <strong>prochaines</strong> transactions uniquement — les commissions déjà figées dans les
        commandes et réservations existantes ne changent pas.
    </p>

    @if($errors->any())
        <div class="mb-5 bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 text-sm">
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.settings.update') }}" class="bg-white rounded-2xl border border-black/5 shadow-sm p-6 space-y-5">
        @csrf @method('PUT')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Commission réservations (%) *</label>
                <input type="number" name="reservation_percent" value="{{ old('reservation_percent', rtrim(rtrim(number_format($rates['reservation'] * 100, 2, '.', ''), '0'), '.')) }}" min="0" max="100" step="0.1" required class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                <x-input-error :messages="$errors->get('reservation_percent')" class="mt-1.5"/>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Commission marketplace (%) *</label>
                <input type="number" name="marketplace_percent" value="{{ old('marketplace_percent', rtrim(rtrim(number_format($rates['marketplace'] * 100, 2, '.', ''), '0'), '.')) }}" min="0" max="100" step="0.1" required class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                <x-input-error :messages="$errors->get('marketplace_percent')" class="mt-1.5"/>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Commission partenaire (%) *</label>
                <input type="number" name="partner_percent" value="{{ old('partner_percent', rtrim(rtrim(number_format($rates['partner'] * 100, 2, '.', ''), '0'), '.')) }}" min="0" max="100" step="0.1" required class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                <x-input-error :messages="$errors->get('partner_percent')" class="mt-1.5"/>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Frais de service minimum (FCFA) *</label>
                <input type="number" name="min_service_fee" value="{{ old('min_service_fee', $minServiceFee) }}" min="0" max="100000" step="100" required class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                <x-input-error :messages="$errors->get('min_service_fee')" class="mt-1.5"/>
            </div>
        </div>

        <button type="submit" class="w-full py-3 bg-dokun-green text-white font-bold rounded-xl hover:bg-dokun-green/90 transition text-sm">Enregistrer les paramètres</button>
    </form>
</div>
@endsection
