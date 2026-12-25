@extends('admin.layouts.admin')

@section('title', 'Parcours culturels')
@section('page-title', 'Parcours culturels — Itinéraires guidés')

@section('content')
<div class="flex items-center justify-between gap-3 flex-wrap mb-6">
    <p class="text-sm text-slate-500">Itinéraires enchaînant expériences, artisans et lieux à découvrir, étape par étape.</p>
    <a href="{{ route('admin.cultural-routes.create') }}" class="px-4 py-2.5 bg-dokun-green text-white text-sm font-bold rounded-xl hover:bg-emerald-900 transition">+ Nouveau parcours</a>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
    @if($routes->isEmpty())
        <div class="text-center py-16 text-slate-400 px-6">
            <p class="font-semibold">Aucun parcours pour le moment.</p>
            <a href="{{ route('admin.cultural-routes.create') }}" class="inline-block mt-4 px-5 py-2.5 bg-dokun-green text-white text-sm font-bold rounded-xl hover:bg-emerald-900 transition">Créer le premier parcours</a>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50 text-xs font-bold text-slate-500 uppercase tracking-wider">
                        <th class="text-left px-6 py-4">Parcours</th>
                        <th class="text-left px-6 py-4 hidden sm:table-cell">Étapes</th>
                        <th class="text-left px-6 py-4 hidden md:table-cell">Statut</th>
                        <th class="text-left px-6 py-4">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @foreach($routes as $routeItem)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $routeItem->cover_url }}" alt="" class="w-12 h-12 rounded-xl object-cover bg-slate-100 flex-shrink-0">
                                    <div>
                                        <p class="font-bold text-slate-900">{{ $routeItem->title }}</p>
                                        <p class="text-xs text-slate-400">{{ $routeItem->published_at?->format('d/m/Y') ?? 'Non publié' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 hidden sm:table-cell text-sm text-slate-600">{{ trans_choice('app.routes_steps_count', $routeItem->steps_count) }}</td>
                            <td class="px-6 py-4 hidden md:table-cell">
                                @if($routeItem->is_published)
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">Publié</span>
                                @else
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700">Brouillon</span>
                                @endif
                                @if($routeItem->is_featured)
                                    <span class="block mt-1 w-fit px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700">À la une</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex gap-2 flex-wrap">
                                    <a href="{{ route('admin.cultural-routes.edit', $routeItem) }}" class="px-3 py-1.5 bg-dokun-green text-white text-xs font-bold rounded-lg hover:bg-emerald-900 transition">Modifier</a>
                                    <a href="{{ route('cultural-routes.show', $routeItem) }}" target="_blank" class="px-3 py-1.5 bg-slate-100 text-slate-600 text-xs font-bold rounded-lg hover:bg-slate-200 transition">Aperçu</a>
                                    <form method="POST" action="{{ route('admin.cultural-routes.publish', $routeItem) }}">
                                        @csrf @method('PATCH')
                                        <button class="px-3 py-1.5 text-xs font-bold rounded-lg transition {{ $routeItem->is_published ? 'bg-amber-100 text-amber-700 hover:bg-amber-200' : 'bg-emerald-500 text-white hover:bg-emerald-600' }}">{{ $routeItem->is_published ? 'Dépublier' : 'Publier' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.cultural-routes.destroy', $routeItem) }}" onsubmit="return confirm('Supprimer ce parcours et ses étapes ?');">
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
        <div class="px-6 py-4 border-t border-slate-100">{{ $routes->links() }}</div>
    @endif
</div>
@endsection
