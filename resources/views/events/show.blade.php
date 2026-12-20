<x-app-layout :title="$event->title . ' — ƉƆKUN'">
<div class="pt-24 pb-16 bg-dokun-ivory dark:bg-[#17201D]">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        @if(session('success'))
            <div class="mb-5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-4 font-semibold text-sm">{{ session('success') }}</div>
        @endif

        <nav class="text-xs font-semibold text-dokun-charcoal/50 mb-6 flex items-center gap-2 flex-wrap">
            <a href="{{ route('events.index') }}" class="hover:text-dokun-green">Événements</a>
            <span>/</span>
            <span class="text-dokun-charcoal/80">{{ $event->title }}</span>
        </nav>

        @if($event->status !== 'published')
            <div class="mb-5 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl p-4 text-sm font-semibold">
                Aperçu — cet événement est au statut « {{ $event->status_label }} » et n'est pas encore visible du public.
            </div>
        @endif

        <div class="grid lg:grid-cols-5 gap-8">
            <div class="lg:col-span-3">
                <div class="rounded-3xl overflow-hidden bg-white border border-black/5 shadow-sm">
                    <div class="aspect-[16/9] bg-dokun-green/5">
                        <img src="{{ $event->image_url }}" alt="{{ $event->title }}" class="w-full h-full object-cover">
                    </div>
                </div>

                <div class="mt-6">
                    @if($event->category)
                        <span class="text-xs font-bold uppercase tracking-wider text-dokun-gold">{{ $event->category }}</span>
                    @endif
                    <h1 class="font-serif text-3xl md:text-4xl text-dokun-green mt-2">{{ $event->title }}</h1>

                    <div class="mt-5 flex flex-wrap gap-4 text-sm text-dokun-charcoal/70">
                        <span class="inline-flex items-center gap-2">
                            <svg class="w-4 h-4 text-dokun-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            {{ $event->start_at->translatedFormat('l d F Y · H:i') }}
                            @if($event->end_at) — {{ $event->end_at->format('H:i') }} @endif
                        </span>
                        <span class="inline-flex items-center gap-2">
                            <svg class="w-4 h-4 text-dokun-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            {{ $event->location_name }}, {{ $event->city }}
                        </span>
                    </div>

                    <div class="mt-6 text-dokun-charcoal/75 leading-relaxed">
                        {!! nl2br(e($event->description)) !!}
                    </div>

                    @if($event->address)
                        <div class="mt-5 bg-white rounded-2xl border border-black/5 p-4 text-sm text-dokun-charcoal/70">
                            <span class="font-bold text-dokun-charcoal">Adresse :</span> {{ $event->address }}
                        </div>
                    @endif

                    @if($event->organizer)
                        <div class="mt-5 text-sm text-dokun-charcoal/60">
                            Organisé par <span class="font-bold text-dokun-charcoal">{{ $event->organizer->name }}</span>
                        </div>
                    @endif
                </div>
            </div>

            <aside class="lg:col-span-2">
                <div class="bg-white rounded-3xl border border-black/5 shadow-sm p-6 sticky top-28">
                    <div class="flex items-end justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-dokun-charcoal/45">Tarif</p>
                            <p class="font-serif text-3xl text-dokun-green mt-1">
                                {{ (float) $event->price > 0 ? number_format((float) $event->price, 0, ',', ' ').' FCFA' : 'Gratuit' }}
                            </p>
                        </div>
                        <div class="text-right">
                            @if($event->capacity !== null)
                                <p class="text-xs font-bold uppercase tracking-wider text-dokun-charcoal/45">Places</p>
                                <p class="font-bold text-dokun-charcoal mt-1">{{ max(0, $event->remaining_seats) }} / {{ $event->capacity }}</p>
                            @else
                                <p class="text-xs font-semibold text-dokun-charcoal/50">Entrée libre</p>
                            @endif
                        </div>
                    </div>

                    <div class="border-t border-black/5 my-5"></div>

                    @if($event->start_at->isPast())
                        <p class="text-sm font-semibold text-dokun-charcoal/60">Cet événement est terminé.</p>
                    @elseif($event->remaining_seats !== null && $event->remaining_seats <= 0)
                        <p class="text-sm font-semibold text-red-600">Complet — toutes les places ont été réservées.</p>
                    @else
                        <h2 class="font-serif text-xl text-dokun-green mb-3">S'inscrire</h2>

                        @if($errors->any())
                            <div class="mb-4 bg-red-50 border border-red-200 text-red-700 rounded-xl p-3 text-xs">
                                <ul class="list-disc pl-4 space-y-0.5">
                                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('events.register', $event) }}" class="space-y-3">
                            @csrf
                            <div>
                                <label class="block text-xs font-bold text-dokun-charcoal mb-1">Nom complet *</label>
                                <input type="text" name="name" value="{{ old('name', auth()->user()->name ?? '') }}" required
                                    class="w-full rounded-xl border border-black/10 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-dokun-green">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-dokun-charcoal mb-1">Email *</label>
                                <input type="email" name="email" value="{{ old('email', auth()->user()->email ?? '') }}" required
                                    class="w-full rounded-xl border border-black/10 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-dokun-green">
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-dokun-charcoal mb-1">Téléphone *</label>
                                    <input type="text" name="phone" value="{{ old('phone', auth()->user()->phone ?? '') }}" required
                                        class="w-full rounded-xl border border-black/10 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-dokun-green">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-dokun-charcoal mb-1">Personnes *</label>
                                    <input type="number" name="quantity" min="1" max="{{ $event->remaining_seats ?? 20 }}" value="{{ old('quantity', 1) }}" required
                                        class="w-full rounded-xl border border-black/10 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-dokun-green">
                                </div>
                            </div>
                            <button type="submit" class="w-full bg-dokun-green text-white py-3 rounded-xl font-bold text-sm hover:bg-emerald-900 transition">Réserver ma place</button>
                            <p class="text-[11px] text-dokun-charcoal/50 text-center">L'organisateur vous contactera pour les modalités de paiement si nécessaire.</p>
                        </form>
                    @endif

                    <div class="border-t border-black/5 my-5"></div>
                    <p class="text-xs text-dokun-charcoal/55">{{ $registrationsCount }} personne(s) déjà inscrite(s).</p>
                </div>
            </aside>
        </div>
    </div>
</div>
</x-app-layout>
