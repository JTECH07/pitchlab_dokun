<x-app-layout>
<x-slot name="header">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-dokun-gold">Espace partenaire</p>
            <h1 class="font-serif text-3xl text-dokun-green">Mes événements</h1>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('partner.dashboard') }}" class="border border-black/10 bg-white px-4 py-2.5 rounded-xl font-bold text-sm hover:border-dokun-green transition">Tableau de bord</a>
            <a href="{{ route('partner.events.create') }}" class="bg-dokun-green text-white px-4 py-2.5 rounded-xl font-bold text-sm hover:bg-emerald-900 transition">+ Créer un événement</a>
        </div>
    </div>
</x-slot>

<div class="py-8 bg-dokun-ivory dark:bg-[#17201D] min-h-[60vh]">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        @if(session('success'))
            <div class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-4 font-semibold text-sm">{{ session('success') }}</div>
        @endif

        @if($events->isEmpty())
            <div class="bg-white rounded-3xl p-12 text-center border border-black/5">
                <h2 class="font-serif text-2xl text-dokun-green">Aucun événement créé</h2>
                <p class="text-dokun-charcoal/60 mt-2">Publiez vos expositions, ateliers, visites guidées ou festivals pour les rendre visibles sur ƉƆKUN.</p>
                <a href="{{ route('partner.events.create') }}" class="inline-block mt-6 bg-dokun-green text-white px-6 py-3 rounded-xl font-bold text-sm">Créer mon premier événement</a>
            </div>
        @else
            <div class="bg-white rounded-2xl border border-black/5 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-dokun-ivory/60 border-b border-black/5 text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50">
                            <tr>
                                <th class="text-left px-5 py-4">Événement</th>
                                <th class="text-left px-5 py-4 hidden md:table-cell">Date & lieu</th>
                                <th class="text-left px-5 py-4">Statut</th>
                                <th class="text-left px-5 py-4">Inscriptions</th>
                                <th class="text-right px-5 py-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/5">
                            @foreach($events as $event)
                                <tr class="hover:bg-dokun-ivory/40 transition">
                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-3">
                                            <img src="{{ $event->image_url }}" alt="" class="w-12 h-12 rounded-xl object-cover bg-dokun-green/5">
                                            <div class="min-w-0">
                                                <p class="font-bold text-dokun-charcoal truncate max-w-[240px]">{{ $event->title }}</p>
                                                <p class="text-xs text-dokun-charcoal/50">{{ $event->category ?: 'Sans catégorie' }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 hidden md:table-cell">
                                        <p class="font-semibold text-dokun-charcoal">{{ $event->start_at->format('d/m/Y H:i') }}</p>
                                        <p class="text-xs text-dokun-charcoal/50">{{ $event->location_name }}, {{ $event->city }}</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="px-2.5 py-1 rounded-full text-xs font-bold
                                            {{ $event->status === 'published' ? 'bg-emerald-100 text-emerald-700' : ($event->status === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') }}">
                                            {{ $event->status_label }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4">
                                        <a href="{{ route('partner.events.registrations', $event) }}" class="font-bold text-dokun-green hover:underline">{{ $event->registered_count }}</a>
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex justify-end flex-wrap gap-2">
                                            <a href="{{ route('partner.events.registrations', $event) }}" class="px-3 py-1.5 rounded-lg bg-dokun-green/10 text-dokun-green text-xs font-bold hover:bg-dokun-green/20 transition">Inscriptions</a>
                                            <a href="{{ route('partner.events.edit', $event) }}" class="px-3 py-1.5 rounded-lg bg-dokun-gold/15 text-amber-700 text-xs font-bold hover:bg-dokun-gold/25 transition">Modifier</a>
                                            <form method="POST" action="{{ route('partner.events.destroy', $event) }}" onsubmit="return confirm('Supprimer cet événement ?');">
                                                @csrf @method('DELETE')
                                                <button class="px-3 py-1.5 rounded-lg bg-red-50 text-red-600 text-xs font-bold hover:bg-red-100 transition">Supprimer</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-black/5">{{ $events->links() }}</div>
            </div>
        @endif
    </div>
</div>
</x-app-layout>
