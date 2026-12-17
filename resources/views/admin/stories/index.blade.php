@extends('admin.layouts.admin')

@section('title', 'Histoires')
@section('page-title', 'ƉƆKUN Stories — Bandes dessinées interactives')

@section('content')
<div class="flex items-center justify-between gap-3 flex-wrap mb-6">
    <p class="text-sm text-slate-500">Histoires en scènes racontant de vrais savoir-faire, avec vocabulaire local et mini-quiz.</p>
    <a href="{{ route('admin.stories.create') }}" class="px-4 py-2.5 bg-dokun-green text-white text-sm font-bold rounded-xl hover:bg-emerald-900 transition">+ Nouvelle histoire</a>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
    @if($stories->isEmpty())
        <div class="text-center py-16 text-slate-400 px-6">
            <p class="font-semibold">Aucune histoire pour le moment.</p>
            <a href="{{ route('admin.stories.create') }}" class="inline-block mt-4 px-5 py-2.5 bg-dokun-green text-white text-sm font-bold rounded-xl hover:bg-emerald-900 transition">Créer la première histoire</a>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50 text-xs font-bold text-slate-500 uppercase tracking-wider">
                        <th class="text-left px-6 py-4">Histoire</th>
                        <th class="text-left px-6 py-4 hidden sm:table-cell">Artisan / Savoir-faire</th>
                        <th class="text-left px-6 py-4 hidden md:table-cell">Statut</th>
                        <th class="text-left px-6 py-4">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @foreach($stories as $story)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $story->cover_url }}" alt="" class="w-12 h-12 rounded-xl object-cover bg-slate-100 flex-shrink-0">
                                    <div>
                                        <p class="font-bold text-slate-900">{{ $story->title }}</p>
                                        <p class="text-xs text-slate-400">{{ trans_choice('app.stories_scenes_count', $story->scenes_count) }} · {{ $story->published_at?->format('d/m/Y') ?? 'Non publiée' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 hidden sm:table-cell text-sm text-slate-600">
                                <p>{{ $story->artisan ? trim($story->artisan->first_name.' '.$story->artisan->last_name) : '—' }}</p>
                                <p class="text-xs text-slate-400">{{ $story->savoirFaire->name ?? 'Sans savoir-faire' }}</p>
                            </td>
                            <td class="px-6 py-4 hidden md:table-cell">
                                @if($story->is_published)
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">Publiée</span>
                                @else
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700">Brouillon</span>
                                @endif
                                @if($story->is_featured)
                                    <span class="block mt-1 w-fit px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700">À la une</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex gap-2 flex-wrap">
                                    <a href="{{ route('admin.stories.edit', $story) }}" class="px-3 py-1.5 bg-dokun-green text-white text-xs font-bold rounded-lg hover:bg-emerald-900 transition">Modifier</a>
                                    <a href="{{ route('stories.show', $story) }}" target="_blank" class="px-3 py-1.5 bg-slate-100 text-slate-600 text-xs font-bold rounded-lg hover:bg-slate-200 transition">Aperçu</a>
                                    <form method="POST" action="{{ route('admin.stories.publish', $story) }}">
                                        @csrf @method('PATCH')
                                        <button class="px-3 py-1.5 text-xs font-bold rounded-lg transition {{ $story->is_published ? 'bg-amber-100 text-amber-700 hover:bg-amber-200' : 'bg-emerald-500 text-white hover:bg-emerald-600' }}">{{ $story->is_published ? 'Dépublier' : 'Publier' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.stories.destroy', $story) }}" onsubmit="return confirm('Supprimer cette histoire et ses scènes ?');">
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
        <div class="px-6 py-4 border-t border-slate-100">{{ $stories->links() }}</div>
    @endif
</div>
@endsection
