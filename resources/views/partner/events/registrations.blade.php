<x-app-layout>
<x-slot name="header">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-dokun-gold">Inscriptions</p>
            <h1 class="font-serif text-3xl text-dokun-green">{{ $event->title }}</h1>
            <p class="text-sm text-dokun-charcoal/55 mt-1">{{ $event->start_at->format('d/m/Y H:i') }} · {{ $event->location_name }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('partner.events.index') }}" class="border border-black/10 bg-white px-4 py-2.5 rounded-xl font-bold text-sm hover:border-dokun-green transition">Mes événements</a>
            <a href="{{ route('events.show', $event) }}" target="_blank" class="border border-black/10 bg-white px-4 py-2.5 rounded-xl font-bold text-sm hover:border-dokun-green transition">Voir la page publique</a>
        </div>
    </div>
</x-slot>

<div class="py-8 bg-dokun-ivory dark:bg-[#17201D] min-h-[60vh]">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid sm:grid-cols-3 gap-4 mb-6">
            <div class="bg-white rounded-2xl p-5 border border-black/5">
                <p class="text-xs font-bold uppercase tracking-wider text-dokun-charcoal/45">Inscrits</p>
                <p class="font-serif text-3xl text-dokun-green mt-2">{{ $event->registered_count }}</p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-black/5">
                <p class="text-xs font-bold uppercase tracking-wider text-dokun-charcoal/45">Capacité</p>
                <p class="font-serif text-3xl text-dokun-green mt-2">{{ $event->capacity ?? '∞' }}</p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-black/5">
                <p class="text-xs font-bold uppercase tracking-wider text-dokun-charcoal/45">Statut</p>
                <p class="font-bold text-dokun-charcoal mt-3">{{ $event->status_label }}</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-black/5 overflow-hidden">
            @if($registrations->isEmpty())
                <div class="p-10 text-center text-sm text-dokun-charcoal/55">Aucune inscription pour le moment.</div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-dokun-ivory/60 text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 border-b border-black/5">
                            <tr>
                                <th class="text-left px-5 py-4">Participant</th>
                                <th class="text-left px-5 py-4">Contact</th>
                                <th class="text-center px-5 py-4">Personnes</th>
                                <th class="text-left px-5 py-4">Date d'inscription</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/5">
                            @foreach($registrations as $registration)
                                <tr class="hover:bg-dokun-ivory/40">
                                    <td class="px-5 py-4 font-bold text-dokun-charcoal">{{ $registration->name }}</td>
                                    <td class="px-5 py-4">
                                        <p class="text-dokun-charcoal/70">{{ $registration->email }}</p>
                                        <p class="text-xs text-dokun-charcoal/50">{{ $registration->phone }}</p>
                                    </td>
                                    <td class="px-5 py-4 text-center font-bold">{{ $registration->quantity }}</td>
                                    <td class="px-5 py-4 text-dokun-charcoal/60">{{ $registration->created_at->format('d/m/Y H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-black/5">{{ $registrations->links() }}</div>
            @endif
        </div>
    </div>
</div>
</x-app-layout>
