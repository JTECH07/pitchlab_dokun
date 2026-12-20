<x-app-layout title="Événements — ƉƆKUN">
<div class="pt-24 pb-16 bg-dokun-ivory dark:bg-[#17201D]">
    <section class="bg-dokun-green text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16">
            <span class="text-dokun-gold text-xs font-bold tracking-[0.2em] uppercase">Agenda culturel</span>
            <h1 class="font-serif text-4xl md:text-5xl mt-3">Événements & rendez-vous</h1>
            <p class="text-white/70 mt-4 max-w-2xl">Expositions, festivals, ateliers et visites organisés par les artisans, guides, hôtels, agences et institutions partenaires de ƉƆKUN.</p>

            <form method="GET" action="{{ route('events.index') }}" class="mt-8 grid sm:grid-cols-2 lg:grid-cols-4 gap-3 bg-white/10 border border-white/15 rounded-2xl p-3 backdrop-blur">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Rechercher un événement, un lieu..."
                    class="lg:col-span-2 bg-white/90 text-dokun-charcoal rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-dokun-gold">
                <select name="category" class="bg-white/90 text-dokun-charcoal rounded-xl px-4 py-3 text-sm">
                    <option value="">Toutes les catégories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>
                    @endforeach
                </select>
                <button class="bg-dokun-gold hover:bg-amber-600 text-white rounded-xl px-5 py-3 font-bold text-sm transition">Rechercher</button>
            </form>
        </div>
    </section>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="flex flex-wrap items-center justify-between gap-4 mb-8">
            <div class="flex gap-2">
                <a href="{{ route('events.index') }}" class="px-4 py-2 rounded-full text-sm font-bold border transition {{ !$showPast ? 'bg-dokun-green text-white border-dokun-green' : 'bg-white text-dokun-charcoal/70 border-black/10' }}">À venir</a>
                <a href="{{ route('events.index', array_merge(request()->except('past', 'page'), ['past' => 1])) }}" class="px-4 py-2 rounded-full text-sm font-bold border transition {{ $showPast ? 'bg-dokun-green text-white border-dokun-green' : 'bg-white text-dokun-charcoal/70 border-black/10' }}">Passés</a>
            </div>
            @if($categories->isNotEmpty())
                <div class="flex flex-wrap gap-2">
                    @foreach($categories as $cat)
                        <a href="{{ route('events.index', array_merge(request()->except('category', 'page'), ['category' => $cat])) }}"
                            class="px-3 py-1.5 rounded-full text-xs font-bold border transition {{ request('category') === $cat ? 'bg-dokun-gold text-white border-dokun-gold' : 'bg-white text-dokun-charcoal/70 border-black/10' }}">{{ $cat }}</a>
                    @endforeach
                </div>
            @endif
        </div>

        @if($events->isEmpty())
            <div class="bg-white rounded-3xl p-14 text-center border border-black/5">
                <h2 class="font-serif text-2xl text-dokun-green">Aucun événement pour le moment</h2>
                <p class="text-dokun-charcoal/60 mt-2">Revenez bientôt pour découvrir les prochains rendez-vous culturels.</p>
            </div>
        @else
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($events as $event)
                    @php
                        $remaining = $event->remaining_seats;
                        $isFull = $remaining !== null && $remaining <= 0;
                    @endphp
                    <article class="bg-white rounded-3xl overflow-hidden border border-black/5 shadow-sm hover:shadow-xl transition-all duration-300 flex flex-col">
                        <a href="{{ route('events.show', $event) }}" class="relative block aspect-[16/10] overflow-hidden bg-dokun-green/5">
                            <img src="{{ $event->image_url }}" alt="{{ $event->title }}" loading="lazy" class="w-full h-full object-cover hover:scale-105 transition-transform duration-500">
                            @if($event->is_featured)
                                <span class="absolute top-3 left-3 bg-dokun-gold text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full">À la une</span>
                            @endif
                            @if($event->category)
                                <span class="absolute bottom-3 left-3 bg-black/60 text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full backdrop-blur">{{ $event->category }}</span>
                            @endif
                        </a>
                        <div class="p-5 flex flex-col flex-1">
                            <p class="text-xs font-bold text-dokun-gold uppercase tracking-wider">{{ $event->start_at->translatedFormat('d M Y · H:i') }}</p>
                            <h3 class="font-serif text-xl text-dokun-charcoal mt-2 leading-snug">
                                <a href="{{ route('events.show', $event) }}" class="hover:text-dokun-green transition">{{ $event->title }}</a>
                            </h3>
                            <p class="text-sm text-dokun-charcoal/60 mt-2">{{ $event->location_name }}, {{ $event->city }}</p>
                            <div class="mt-auto pt-4 flex items-center justify-between gap-3">
                                <span class="font-bold text-dokun-green text-sm">
                                    {{ (float) $event->price > 0 ? number_format((float) $event->price, 0, ',', ' ').' FCFA' : 'Gratuit' }}
                                </span>
                                @if($isFull)
                                    <span class="text-xs font-bold text-red-600">Complet</span>
                                @else
                                    <a href="{{ route('events.show', $event) }}" class="bg-dokun-green text-white px-4 py-2 rounded-xl text-xs font-bold hover:bg-emerald-900 transition">Voir / S'inscrire</a>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-10">{{ $events->links() }}</div>
        @endif
    </div>
</div>
</x-app-layout>
