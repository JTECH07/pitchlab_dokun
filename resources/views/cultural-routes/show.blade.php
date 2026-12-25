<x-app-layout :title="$culturalRoute->title . ' — ƉƆKUN'">
@php
    $fmtDuration = function ($minutes) {
        $minutes = (int) $minutes;
        if ($minutes <= 0) return null;
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;
        return $h > 0 ? ($m > 0 ? "{$h} h {$m}" : "{$h} h") : "{$m} min";
    };
@endphp
<div class="pt-24 pb-16 bg-dokun-ivory dark:bg-[#17201D]">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

        <nav class="text-xs font-semibold text-dokun-charcoal/50 mb-6 flex items-center gap-2 flex-wrap">
            <a href="{{ route('cultural-routes.index') }}" class="hover:text-dokun-green">{{ __('app.routes_back') }}</a>
            <span>/</span>
            <span class="text-dokun-charcoal/80">{{ $culturalRoute->title }}</span>
        </nav>

        @if(!$culturalRoute->is_published)
            <div class="mb-5 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl p-4 text-sm font-semibold">{{ __('app.routes_preview') }}</div>
        @endif

        <header class="relative rounded-3xl overflow-hidden bg-dokun-green text-white mb-8">
            <img src="{{ $culturalRoute->cover_url }}" alt="{{ $culturalRoute->title }}" class="absolute inset-0 w-full h-full object-cover opacity-40">
            <div class="absolute inset-0 bg-gradient-to-t from-dokun-green via-dokun-green/60 to-transparent"></div>
            <div class="relative px-6 py-10 md:px-10 md:py-14">
                <div class="flex flex-wrap items-center gap-2 mb-4">
                    <span class="bg-dokun-gold text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full">{{ __('app.routes_badge') }}</span>
                    @if($culturalRoute->is_featured)
                        <span class="bg-white/15 backdrop-blur text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full">{{ __('app.routes_featured') }}</span>
                    @endif
                </div>
                <h1 class="font-serif text-3xl md:text-5xl leading-tight">{{ $culturalRoute->title }}</h1>
                @if($culturalRoute->summary)
                    <p class="text-white/80 mt-4 max-w-2xl">{{ $culturalRoute->summary }}</p>
                @endif
                <div class="flex flex-wrap gap-2 mt-6">
                    <span class="bg-white/15 backdrop-blur text-white text-xs font-bold px-3 py-1.5 rounded-full">{{ trans_choice('app.routes_steps_count', $culturalRoute->steps->count()) }}</span>
                    @if($d = $fmtDuration($culturalRoute->total_duration_minutes))
                        <span class="bg-white/15 backdrop-blur text-white text-xs font-bold px-3 py-1.5 rounded-full">{{ __('app.routes_total_duration') }} : {{ $d }}</span>
                    @endif
                    @if($culturalRoute->estimated_budget > 0)
                        <span class="bg-white/15 backdrop-blur text-white text-xs font-bold px-3 py-1.5 rounded-full">{{ __('app.routes_estimated_budget') }} : {{ number_format($culturalRoute->estimated_budget, 0, ',', ' ') }} FCFA</span>
                    @endif
                </div>
            </div>
        </header>

        @if($culturalRoute->description)
            <div class="bg-white rounded-3xl border border-black/5 shadow-sm p-6 md:p-8 mb-8 text-dokun-charcoal/80 leading-relaxed whitespace-pre-line">{{ $culturalRoute->description }}</div>
        @endif

        {{-- Étapes du parcours --}}
        <ol class="relative space-y-5 before:absolute before:left-[19px] md:before:left-[23px] before:top-2 before:bottom-2 before:w-0.5 before:bg-dokun-gold/40">
            @foreach($culturalRoute->steps as $step)
                <li class="relative flex gap-4 md:gap-5">
                    <span class="relative z-10 flex-shrink-0 w-10 h-10 md:w-12 md:h-12 rounded-full bg-dokun-green text-white font-serif font-bold flex items-center justify-center shadow">{{ $step->position }}</span>
                    <div class="flex-1 bg-white rounded-3xl border border-black/5 shadow-sm p-5 md:p-6">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <h2 class="font-serif text-xl text-dokun-charcoal">{{ $step->display_title }}</h2>
                            <div class="flex flex-wrap gap-2">
                                @if($d = $fmtDuration($step->duration_minutes ?? $step->experience?->duration_minutes))
                                    <span class="bg-dokun-ivory text-dokun-charcoal/70 text-[11px] font-bold px-2.5 py-1 rounded-full">{{ $d }}</span>
                                @endif
                                @if($step->experience)
                                    <span class="bg-dokun-ivory text-dokun-charcoal/70 text-[11px] font-bold px-2.5 py-1 rounded-full">{{ number_format((float) $step->experience->price, 0, ',', ' ') }} FCFA</span>
                                @endif
                            </div>
                        </div>

                        @if($step->description)
                            <p class="text-sm text-dokun-charcoal/70 mt-3 leading-relaxed">{{ $step->description }}</p>
                        @elseif($step->experience?->summary)
                            <p class="text-sm text-dokun-charcoal/70 mt-3 leading-relaxed">{{ $step->experience->summary }}</p>
                        @endif

                        @if($step->address)
                            <p class="text-xs font-semibold text-dokun-charcoal/50 mt-3 flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-dokun-gold flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                {{ $step->address }}
                            </p>
                        @endif

                        <div class="flex flex-wrap items-center gap-3 mt-4">
                            @if($step->experience)
                                <a href="{{ route('payment.confirm', $step->experience->artisan_id) }}?experience_id={{ $step->experience->id }}" class="bg-dokun-gold text-white px-3.5 py-2 rounded-lg text-xs font-bold hover:bg-amber-600 transition">{{ __('app.routes_book_experience') }}</a>
                            @endif
                            @if($step->artisan)
                                <a href="{{ route('artisans.show', $step->artisan->id) }}" class="inline-block text-dokun-green font-bold text-sm hover:underline">{{ __('app.routes_meet_artisan') }} →</a>
                            @elseif($step->experience?->artisan)
                                <a href="{{ route('artisans.show', $step->experience->artisan->id) }}" class="inline-block text-dokun-green font-bold text-sm hover:underline">{{ __('app.routes_meet_artisan') }} →</a>
                            @endif
                        </div>
                    </div>
                </li>
            @endforeach
        </ol>

        @if($markers->isNotEmpty())
            <section class="mt-10">
                <h2 class="font-serif text-2xl text-dokun-green mb-4">{{ __('app.routes_map_title') }}</h2>
                <div id="route-map" class="w-full h-80 rounded-3xl overflow-hidden border border-black/5 shadow-sm z-0"></div>
            </section>
        @endif

        <div class="mt-10">
            <a href="{{ route('cultural-routes.index') }}" class="text-dokun-gold font-semibold hover:underline">← {{ __('app.routes_back') }}</a>
        </div>
    </div>
</div>

@if($markers->isNotEmpty())
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    const markers = @json($markers);
    const map = L.map('route-map').setView(markers[0].coordinates, 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);
    const latLngs = [];
    markers.forEach(function (marker, index) {
        latLngs.push(marker.coordinates);
        L.marker(marker.coordinates)
            .addTo(map)
            .bindPopup('<strong>' + (index + 1) + '. ' + marker.title.replace(/</g, '&lt;') + '</strong>');
    });
    if (latLngs.length > 1) {
        L.polyline(latLngs, { color: '#C99424', weight: 3, dashArray: '6 8' }).addTo(map);
        map.fitBounds(latLngs, { padding: [30, 30] });
    }
})();
</script>
@endif
</x-app-layout>
