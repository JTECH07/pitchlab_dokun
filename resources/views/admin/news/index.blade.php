@extends('admin.layouts.admin')

@section('title', 'Actualités')
@section('page-title', 'Actualités de la welcome')

@section('content')
<div class="flex items-center justify-between gap-3 flex-wrap mb-6">
    <p class="text-sm text-slate-500">Les 3 dernières actualités actives s'affichent sur la page d'accueil.</p>
    <a href="{{ route('admin.news.create') }}" class="px-4 py-2.5 bg-dokun-green text-white text-sm font-bold rounded-xl hover:bg-emerald-900 transition">+ Nouvelle actualité</a>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
    @if($posts->isEmpty())
        <div class="text-center py-16 text-slate-400 px-6">
            <p class="font-semibold">Aucune actualité.</p>
            <a href="{{ route('admin.news.create') }}" class="inline-block mt-4 px-5 py-2.5 bg-dokun-green text-white text-sm font-bold rounded-xl hover:bg-emerald-900 transition">Créer la première actualité</a>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50 text-xs font-bold text-slate-500 uppercase tracking-wider">
                        <th class="text-left px-6 py-4">Actualité</th>
                        <th class="text-left px-6 py-4 hidden sm:table-cell">Date</th>
                        <th class="text-left px-6 py-4">Statut</th>
                        <th class="text-left px-6 py-4">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @foreach($posts as $post)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $post->image_url }}" alt="" class="w-12 h-12 rounded-xl object-cover bg-slate-100 flex-shrink-0">
                                    <div>
                                        <p class="font-bold text-slate-900">{{ $post->title_fr }}</p>
                                        <p class="text-xs text-slate-400">{{ $post->tag ?: 'Sans étiquette' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 hidden sm:table-cell text-sm text-slate-600">{{ $post->published_at?->format('d/m/Y') ?? '—' }}</td>
                            <td class="px-6 py-4">
                                @if($post->is_active)
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">Visible</span>
                                @else
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600">Masquée</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex gap-2 flex-wrap">
                                    <a href="{{ route('admin.news.edit', $post) }}" class="px-3 py-1.5 bg-dokun-green text-white text-xs font-bold rounded-lg hover:bg-emerald-900 transition">Modifier</a>
                                    <form method="POST" action="{{ route('admin.news.toggle', $post) }}">
                                        @csrf @method('PATCH')
                                        <button class="px-3 py-1.5 text-xs font-bold rounded-lg transition {{ $post->is_active ? 'bg-amber-100 text-amber-700 hover:bg-amber-200' : 'bg-emerald-500 text-white hover:bg-emerald-600' }}">{{ $post->is_active ? 'Masquer' : 'Afficher' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.news.destroy', $post) }}" onsubmit="return confirm('Supprimer cette actualité ?');">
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
        <div class="px-6 py-4 border-t border-slate-100">{{ $posts->links() }}</div>
    @endif
</div>
@endsection
