<x-app-layout>
<x-slot name="header">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-dokun-gold">Espace partenaire</p>
            <h1 class="font-serif text-3xl text-dokun-green">Tableau de bord</h1>
            <p class="text-sm text-dokun-charcoal/55 mt-1">{{ $profile->organization_name }} · {{ $profile->label }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('partner.events.index') }}" class="border border-black/10 bg-white px-4 py-2.5 rounded-xl font-bold text-sm hover:border-dokun-green transition">Mes événements</a>
            <a href="{{ route('partner.events.create') }}" class="bg-dokun-green text-white px-4 py-2.5 rounded-xl font-bold text-sm hover:bg-emerald-900 transition">+ Créer un événement</a>
        </div>
    </div>
</x-slot>

<div class="py-8 bg-dokun-ivory dark:bg-[#17201D] min-h-[60vh]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @if(session('success'))
            <div class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-4 font-semibold text-sm">{{ session('success') }}</div>
        @endif

        {{-- Lien de parrainage --}}
        <section class="bg-dokun-green text-white rounded-3xl p-6 md:p-8 mb-7 relative overflow-hidden">
            <div class="relative flex flex-col lg:flex-row lg:items-center gap-4 justify-between">
                <div>
                    <p class="text-dokun-gold text-xs font-bold uppercase tracking-wider">Votre code de parrainage</p>
                    <h2 class="font-serif text-2xl md:text-3xl mt-1">Générez des réservations et suivez vos commissions</h2>
                    <p class="text-white/65 text-sm mt-2 max-w-2xl">Partagez ce lien avec vos clients. Chaque réservation effectuée après leur visite vous est attribuée.</p>
                </div>
                <div class="bg-white/10 border border-white/20 rounded-2xl p-4 min-w-[280px]">
                    <p class="text-xs text-white/60 font-bold uppercase tracking-wider">Code</p>
                    <p class="font-serif text-2xl text-dokun-gold tracking-widest">{{ $profile->referral_code }}</p>
                    <div class="mt-3 flex gap-2">
                        <input id="referral-link" type="text" readonly value="{{ route('experiences.index', ['ref' => $profile->referral_code]) }}"
                            class="flex-1 min-w-0 rounded-xl bg-white/90 text-dokun-charcoal px-3 py-2 text-xs">
                        <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('referral-link').value); this.textContent='Copié !';"
                            class="bg-dokun-gold text-white px-4 py-2 rounded-xl text-sm font-bold hover:bg-amber-600 transition">Copier</button>
                    </div>
                </div>
            </div>
        </section>

        {{-- Stats --}}
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
            <div class="bg-white rounded-2xl p-5 border border-black/5">
                <p class="text-xs font-bold uppercase tracking-wider text-dokun-charcoal/45">Visites parrainées</p>
                <p class="font-serif text-4xl text-dokun-green mt-2">{{ $visitsCount }}</p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-black/5">
                <p class="text-xs font-bold uppercase tracking-wider text-dokun-charcoal/45">Clients orientés</p>
                <p class="font-serif text-4xl text-dokun-green mt-2">{{ $reservationsCount }}</p>
                <p class="text-xs text-dokun-charcoal/50 mt-1">{{ $paidCount }} payée(s)</p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-black/5">
                <p class="text-xs font-bold uppercase tracking-wider text-dokun-charcoal/45">Commissions acquises</p>
                <p class="font-serif text-4xl text-dokun-green mt-2">{{ number_format($commission, 0, ',', ' ') }} <span class="text-sm">FCFA</span></p>
                <p class="text-xs text-dokun-charcoal/50 mt-1">{{ number_format($paidTotal, 0, ',', ' ') }} FCFA réservés</p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-black/5">
                <p class="text-xs font-bold uppercase tracking-wider text-dokun-charcoal/45">Taux de conversion</p>
                <p class="font-serif text-4xl text-dokun-green mt-2">{{ number_format($conversion, 1, ',', ' ') }} %</p>
                <p class="text-xs text-dokun-charcoal/50 mt-1">visites → réservations payées</p>
            </div>
        </div>

        <div class="grid lg:grid-cols-3 gap-6">
            {{-- Reservations --}}
            <section class="lg:col-span-2 bg-white rounded-3xl border border-black/5 overflow-hidden">
                <div class="p-5 border-b border-black/5 flex items-center justify-between">
                    <h2 class="font-serif text-xl text-dokun-green">Réservations générées</h2>
                    <span class="text-xs font-bold text-dokun-charcoal/45">{{ $reservationsCount }} au total</span>
                </div>
                @if($reservations->isEmpty())
                    <div class="p-10 text-center text-sm text-dokun-charcoal/55">
                        Aucune réservation attribuée pour le moment. Partagez votre lien pour commencer.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-dokun-ivory/60 text-xs font-bold uppercase tracking-wider text-dokun-charcoal/45">
                                <tr class="border-b border-black/5">
                                    <th class="text-left px-5 py-3">Client</th>
                                    <th class="text-left px-5 py-3 hidden sm:table-cell">Expérience</th>
                                    <th class="text-left px-5 py-3 hidden md:table-cell">Date</th>
                                    <th class="text-right px-5 py-3">Montant</th>
                                    <th class="text-right px-5 py-3">Commission</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-black/5">
                                @foreach($reservations as $reservation)
                                    <tr>
                                        <td class="px-5 py-3">
                                            <p class="font-bold text-dokun-charcoal">{{ $reservation->visitor_name }}</p>
                                            <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full {{ $reservation->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                                {{ $reservation->payment_status === 'paid' ? 'Payée' : 'En attente' }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-3 hidden sm:table-cell text-dokun-charcoal/70">{{ $reservation->experience_type ?? 'Visite libre' }}</td>
                                        <td class="px-5 py-3 hidden md:table-cell text-dokun-charcoal/60">{{ $reservation->created_at->format('d/m/Y') }}</td>
                                        <td class="px-5 py-3 text-right font-semibold">{{ number_format((float) $reservation->total_amount, 0, ',', ' ') }} FCFA</td>
                                        <td class="px-5 py-3 text-right font-bold text-dokun-green">{{ number_format((float) $reservation->partner_commission, 0, ',', ' ') }} FCFA</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            {{-- Profile --}}
            <section class="bg-white rounded-3xl border border-black/5 p-5">
                <h2 class="font-serif text-xl text-dokun-green mb-4">Mon profil partenaire</h2>
                <form method="POST" action="{{ route('partner.profile.update') }}" class="space-y-3">
                    @csrf @method('PATCH')
                    <div>
                        <label class="block text-xs font-bold text-dokun-charcoal mb-1">Type d'acteur</label>
                        <select name="type" class="w-full rounded-xl border border-black/10 px-3 py-2.5 text-sm">
                            @foreach(['guide' => 'Guide touristique', 'hotel' => 'Hôtel', 'agency' => 'Agence de voyage', 'institution' => 'Institution culturelle', 'researcher' => 'Chercheur', 'partner' => 'Partenaire'] as $key => $label)
                                <option value="{{ $key }}" @selected($profile->type === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-dokun-charcoal mb-1">Organisation / nom public</label>
                        <input type="text" name="organization_name" value="{{ old('organization_name', $profile->organization_name) }}" required
                            class="w-full rounded-xl border border-black/10 px-3 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-dokun-charcoal mb-1">Téléphone</label>
                        <input type="text" name="phone" value="{{ old('phone', $profile->phone) }}"
                            class="w-full rounded-xl border border-black/10 px-3 py-2.5 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-dokun-charcoal mb-1">Ville</label>
                            <input type="text" name="city" value="{{ old('city', $profile->city) }}"
                                class="w-full rounded-xl border border-black/10 px-3 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-dokun-charcoal mb-1">Site web</label>
                            <input type="url" name="website" value="{{ old('website', $profile->website) }}" placeholder="https://..."
                                class="w-full rounded-xl border border-black/10 px-3 py-2.5 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-dokun-charcoal mb-1">Présentation</label>
                        <textarea name="description" rows="3" class="w-full rounded-xl border border-black/10 px-3 py-2.5 text-sm">{{ old('description', $profile->description) }}</textarea>
                    </div>
                    @if($errors->any())
                        <p class="text-xs text-red-600 font-semibold">Merci de vérifier les champs du profil.</p>
                    @endif
                    <button class="w-full bg-dokun-green text-white py-2.5 rounded-xl text-sm font-bold hover:bg-emerald-900 transition">Enregistrer</button>
                </form>
            </section>
        </div>

        {{-- Events --}}
        <div class="grid lg:grid-cols-2 gap-6 mt-6">
            <section class="bg-white rounded-3xl border border-black/5 p-5">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-serif text-xl text-dokun-green">Mes événements</h2>
                    <a href="{{ route('partner.events.index') }}" class="text-xs font-bold text-dokun-green hover:underline">{{ $eventsCount }} événement(s) →</a>
                </div>
                @if($events->isEmpty())
                    <p class="text-sm text-dokun-charcoal/55">Vous n'avez pas encore créé d'événement. Publiez expositions, ateliers ou visites pour attirer vos clients.</p>
                    <a href="{{ route('partner.events.create') }}" class="inline-block mt-4 bg-dokun-gold text-white px-4 py-2.5 rounded-xl text-sm font-bold hover:bg-amber-600 transition">Créer un événement</a>
                @else
                    <div class="divide-y divide-black/5">
                        @foreach($events as $event)
                            <div class="py-3 flex items-center gap-3">
                                <img src="{{ $event->image_url }}" alt="" class="w-12 h-12 rounded-xl object-cover bg-dokun-green/5">
                                <div class="flex-1 min-w-0">
                                    <a href="{{ route('partner.events.edit', $event) }}" class="font-bold text-sm text-dokun-charcoal truncate block hover:text-dokun-green">{{ $event->title }}</a>
                                    <p class="text-xs text-dokun-charcoal/50">{{ $event->start_at->format('d/m/Y H:i') }} · {{ $event->status_label }}</p>
                                </div>
                                <a href="{{ route('partner.events.registrations', $event) }}" class="text-xs font-bold text-dokun-green hover:underline">{{ $event->registered_count }} inscrit(s)</a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="bg-white rounded-3xl border border-black/5 p-5">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-serif text-xl text-dokun-green">Expériences à recommander</h2>
                    <a href="{{ route('experiences.index', ['ref' => $profile->referral_code]) }}" class="text-xs font-bold text-dokun-green hover:underline">{{ $experiencesCount }} publiées →</a>
                </div>
                <div class="divide-y divide-black/5">
                    @foreach($experiences as $experience)
                        <a href="{{ route('experiences.index', ['ref' => $profile->referral_code]) }}" class="py-3 flex items-center gap-3 group">
                            <img src="{{ $experience->image_url ?? asset('images/poterie_en_action.png') }}" alt="" class="w-12 h-12 rounded-xl object-cover bg-dokun-green/5">
                            <div class="flex-1 min-w-0">
                                <p class="font-bold text-sm text-dokun-charcoal truncate group-hover:text-dokun-green">{{ $experience->title }}</p>
                                <p class="text-xs text-dokun-charcoal/50">{{ $experience->artisan->professional_name ?? $experience->artisan->first_name }} · {{ number_format((float) $experience->price, 0, ',', ' ') }} FCFA</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        </div>
    </div>
</div>
</x-app-layout>
