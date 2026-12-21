@extends('admin.layouts.admin')

@section('title', 'Pilotage')
@section('page-title', 'Pilotage & impact — ' . $days . ' derniers jours')

@section('content')
@php
    $fmt = fn ($v) => number_format((float) $v, 0, ',', ' ');
    $k = $data['kpis'] ?? $kpis;
    $commissions = $k['reservation_fees'] + $k['marketplace_commission'];
    $maxDaily = max(1, collect($daily_reservations)->max('total'));
@endphp

<div class="flex gap-2 flex-wrap mb-6">
    @foreach([7 => '7 jours', 30 => '30 jours', 90 => '90 jours'] as $d => $label)
        <a href="{{ route('admin.analytics.index', ['days' => $d]) }}"
            class="px-4 py-2 rounded-xl text-sm font-bold border transition-colors {{ $days === $d ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-300' }}">{{ $label }}</a>
    @endforeach
    <span class="text-xs text-slate-400 self-center">Depuis le {{ $start->format('d/m/Y') }} — données métier de la plateforme.</span>
</div>

{{-- KPIs financiers & conversion --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    @foreach([
        ['Commissions totales (FCFA)', $fmt($commissions), 'Frais réservations + marketplace'],
        ['GMV marketplace (FCFA)', $fmt($k['gmv']), $k['orders_paid'] . ' commande(s) payée(s)'],
        ['Réservations payées', $k['reservations_paid'] . ' / ' . $k['reservations_total'], 'Taux de conversion : ' . $k['conversion_rate'] . ' %'],
        ['Nouvelles utilisatrices / utilisateurs', $k['new_users'], $k['xp_distributed'] . ' XP distribués'],
    ] as [$label, $value, $sub])
        <div class="bg-white rounded-2xl p-5 border border-black/5 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ $label }}</p>
            <p class="font-serif text-3xl text-dokun-green mt-2">{{ $value }}</p>
            <p class="text-xs text-slate-500 mt-1">{{ $sub }}</p>
        </div>
    @endforeach
</div>

@if(!empty($cta_clicks))
<section class="bg-white rounded-2xl border border-black/5 shadow-sm p-6 mb-6">
    <h2 class="font-serif text-xl text-dokun-green mb-4">Clics CTA de la welcome</h2>
    <div class="flex flex-wrap gap-2">
        @foreach($cta_clicks as $click)
            <span class="px-3 py-1.5 rounded-full bg-dokun-green/5 border border-dokun-green/15 text-sm"><span class="font-mono font-bold text-dokun-green">{{ $click['target'] }}</span> · {{ $click['total'] }}</span>
        @endforeach
    </div>
</section>
@endif

<div class="grid lg:grid-cols-3 gap-6 mb-6">
    {{-- Réservations par jour --}}
    <section class="lg:col-span-2 bg-white rounded-2xl border border-black/5 shadow-sm p-6">
        <h2 class="font-serif text-xl text-dokun-green mb-1">Réservations par jour</h2>
        <p class="text-xs text-slate-500 mb-4">Commissions partenaires sur la période : {{ $fmt($k['partner_commission']) }} FCFA</p>
        <div class="flex items-end gap-1 h-36">
            @foreach($daily_reservations as $day)
                <div class="flex-1 flex flex-col items-center justify-end gap-1" title="{{ $day['date'] }} : {{ $day['total'] }}">
                    <div class="w-full rounded-t-md {{ $day['total'] > 0 ? 'bg-dokun-green' : 'bg-slate-100' }}" style="height:{{ max(4, round($day['total'] / $maxDaily * 100)) }}%"></div>
                    @if($loop->first || $loop->last || $loop->iteration % 7 === 0)
                        <span class="text-[9px] text-slate-400">{{ $day['label'] }}</span>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    {{-- Contenu & engagement --}}
    <section class="bg-white rounded-2xl border border-black/5 shadow-sm p-6">
        <h2 class="font-serif text-xl text-dokun-green mb-4">Contenu & engagement</h2>
        <dl class="space-y-2.5 text-sm">
            @foreach([
                ['Artisans publiés', $content['artisans_published']],
                ['Expériences publiées', $content['experiences_published']],
                ['Stories publiées', $content['stories_published']],
                ['Termes du glossaire', $content['glossary_terms']],
                ['Moments publiés', $content['moments_published']],
                ['Événements', $content['events_total']],
                ['Leçons Learn terminées (période)', $content['lessons_completed']],
                ['Stories terminées (période)', $content['stories_completed']],
                ['Missions terminées (période)', $content['missions_completed']],
            ] as [$label, $value])
                <div class="flex items-center justify-between border-b border-slate-50 pb-2">
                    <dt class="text-slate-600">{{ $label }}</dt>
                    <dd class="font-bold text-dokun-green">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
</div>

<div class="grid lg:grid-cols-3 gap-6">
    {{-- Top artisans --}}
    <section class="bg-white rounded-2xl border border-black/5 shadow-sm p-6">
        <h2 class="font-serif text-xl text-dokun-green mb-4">Top artisans (réservations)</h2>
        @forelse($top_artisans as $row)
            <div class="flex items-center justify-between py-2 border-b border-slate-50">
                <span class="font-semibold text-sm text-slate-700">{{ $row['name'] }}</span>
                <span class="text-sm text-slate-500">{{ $row['total'] }} rés. · <span class="font-bold text-dokun-green">{{ $fmt($row['fees']) }} F</span></span>
            </div>
        @empty
            <p class="text-sm text-slate-400">Aucune réservation sur la période.</p>
        @endforelse
    </section>

    {{-- Top catégories --}}
    <section class="bg-white rounded-2xl border border-black/5 shadow-sm p-6">
        <h2 class="font-serif text-xl text-dokun-green mb-4">Top catégories de savoir-faire</h2>
        @forelse($top_categories as $row)
            <div class="flex items-center justify-between py-2 border-b border-slate-50">
                <span class="font-semibold text-sm text-slate-700">{{ $row['name'] }}</span>
                <span class="font-bold text-dokun-green text-sm">{{ $row['total'] }}</span>
            </div>
        @empty
            <p class="text-sm text-slate-400">Aucune donnée sur la période.</p>
        @endforelse
    </section>

    {{-- Impact territorial --}}
    <section class="bg-white rounded-2xl border border-black/5 shadow-sm p-6">
        <h2 class="font-serif text-xl text-dokun-green mb-4">Impact territorial (par quartier)</h2>
        @forelse($by_quartier as $row)
            <div class="flex items-center justify-between py-2 border-b border-slate-50">
                <span class="font-semibold text-sm text-slate-700">{{ $row['name'] }} <span class="text-slate-400 font-normal">({{ $row['artisans'] }} art.)</span></span>
                <span class="text-sm text-slate-500">{{ $row['reservations'] }} rés. · <span class="font-bold text-dokun-green">{{ $fmt($row['fees']) }} F</span></span>
            </div>
        @empty
            <p class="text-sm text-slate-400">Aucun artisan géolocalisé dans un quartier.</p>
        @endforelse
    </section>
</div>
@endsection
