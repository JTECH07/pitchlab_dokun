@extends('admin.layouts.admin')

@section('title', 'Événements')
@section('page-title', 'Modération des événements')

@section('content')
<div class="flex gap-2 flex-wrap mb-5">
    @foreach(['all' => 'Tous', 'pending' => 'En attente', 'published' => 'Publiés', 'rejected' => 'Rejetés'] as $key => $label)
        <a href="{{ route('admin.events.index', array_filter(['status' => $key === 'all' ? null : $key, 'q' => request('q')])) }}"
            class="px-4 py-2 rounded-xl text-sm font-bold border transition-colors {{ request('status', 'all') === $key ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-300' }}">
            {{ $label }}
            <span class="ml-1 text-xs {{ request('status', 'all') === $key ? 'text-slate-300' : 'text-slate-400' }}">({{ $counts[$key] ?? 0 }})</span>
        </a>
    @endforeach
</div>

<form method="GET" action="{{ route('admin.events.index') }}" class="flex flex-wrap gap-2 mb-6">
    @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Titre, lieu, ville..."
        class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm w-72 focus:outline-none focus:ring-2 focus:ring-dokun-green">
    <button class="bg-dokun-green text-white px-4 py-2.5 rounded-xl text-sm font-bold">Rechercher</button>
</form>

<div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
    @if($events->isEmpty())
        <div class="text-center py-16 text-slate-400">
            <p class="font-semibold">Aucun événement trouvé.</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50 text-xs font-bold text-slate-500 uppercase tracking-wider">
                        <th class="text-left px-6 py-4">Événement</th>
                        <th class="text-left px-6 py-4 hidden sm:table-cell">Organisateur</th>
                        <th class="text-left px-6 py-4 hidden md:table-cell">Date & lieu</th>
                        <th class="text-left px-6 py-4">Statut</th>
                        <th class="text-left px-6 py-4">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @foreach($events as $event)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $event->image_url }}" alt="" class="w-12 h-12 rounded-xl object-cover bg-slate-100">
                                    <div>
                                        <p class="font-bold text-slate-900">{{ $event->title }}</p>
                                        <p class="text-xs text-slate-400">{{ $event->category ?: 'Sans catégorie' }} · {{ $event->registrations_count }} inscription(s)</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 hidden sm:table-cell text-sm text-slate-600">
                                {{ $event->organizer->name ?? '—' }}
                            </td>
                            <td class="px-6 py-4 hidden md:table-cell">
                                <p class="text-sm font-semibold text-slate-700">{{ $event->start_at->format('d/m/Y H:i') }}</p>
                                <p class="text-xs text-slate-400">{{ $event->location_name }}, {{ $event->city }}</p>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-3 py-1 rounded-full text-xs font-bold
                                    {{ $event->status === 'published' ? 'bg-emerald-100 text-emerald-700' : ($event->status === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') }}">
                                    {{ $event->status_label }}
                                </span>
                                @if($event->is_featured)
                                    <span class="block mt-1 w-fit px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700">À la une</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex gap-2 flex-wrap">
                                    @foreach(['published' => 'Publier', 'rejected' => 'Rejeter', 'pending' => 'En attente'] as $st => $label)
                                        @if($event->status !== $st)
                                            <form method="POST" action="{{ route('admin.events.status', $event) }}">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="status" value="{{ $st }}">
                                                <button class="px-3 py-1.5 text-xs font-bold rounded-lg transition {{ $st === 'published' ? 'bg-emerald-500 text-white hover:bg-emerald-600' : ($st === 'rejected' ? 'bg-red-100 text-red-700 hover:bg-red-200' : 'bg-slate-100 text-slate-600 hover:bg-slate-200') }}">{{ $label }}</button>
                                            </form>
                                        @endif
                                    @endforeach
                                    <form method="POST" action="{{ route('admin.events.featured', $event) }}">
                                        @csrf @method('PATCH')
                                        <button class="px-3 py-1.5 bg-amber-50 text-amber-700 text-xs font-bold rounded-lg hover:bg-amber-100 transition">{{ $event->is_featured ? 'Retirer' : 'À la une' }}</button>
                                    </form>
                                    <a href="{{ route('events.show', $event) }}" target="_blank" class="px-3 py-1.5 bg-slate-100 text-slate-600 text-xs font-bold rounded-lg hover:bg-slate-200 transition">Aperçu</a>
                                    <form method="POST" action="{{ route('admin.events.destroy', $event) }}" onsubmit="return confirm('Supprimer cet événement ?');">
                                        @csrf @method('DELETE')
                                        <button class="px-3 py-1.5 bg-red-50 text-red-600 text-xs font-bold rounded-lg hover:bg-red-100 transition">Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-slate-100">{{ $events->links() }}</div>
    @endif
</div>
@endsection
