@extends('admin.layouts.admin')

@section('title', 'Glossaire')
@section('page-title', 'Glossaire culturel ƉƆKUN')

@section('content')
<div class="flex items-center justify-between gap-3 flex-wrap mb-6">
    <p class="text-sm text-slate-500">Termes en langues locales : signification, prononciation, contexte et traduction.</p>
    <a href="{{ route('admin.glossary.create') }}" class="px-4 py-2.5 bg-dokun-green text-white text-sm font-bold rounded-xl hover:bg-emerald-900 transition">+ Nouveau terme</a>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
    @if($terms->isEmpty())
        <div class="text-center py-16 text-slate-400 px-6">
            <p class="font-semibold">Aucun terme dans le glossaire.</p>
            <a href="{{ route('admin.glossary.create') }}" class="inline-block mt-4 px-5 py-2.5 bg-dokun-green text-white text-sm font-bold rounded-xl hover:bg-emerald-900 transition">Ajouter le premier terme</a>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50 text-xs font-bold text-slate-500 uppercase tracking-wider">
                        <th class="text-left px-6 py-4">Terme</th>
                        <th class="text-left px-6 py-4 hidden sm:table-cell">Langue / Catégorie</th>
                        <th class="text-left px-6 py-4 hidden md:table-cell">Signification (FR)</th>
                        <th class="text-left px-6 py-4">Statut</th>
                        <th class="text-left px-6 py-4">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @foreach($terms as $term)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-4">
                                <p class="font-serif font-bold text-slate-900 text-lg leading-tight">{{ $term->local_term }}</p>
                                @if($term->pronunciation)
                                    <p class="text-xs text-slate-400">[{{ $term->pronunciation }}]</p>
                                @endif
                            </td>
                            <td class="px-6 py-4 hidden sm:table-cell">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-dokun-green/10 text-dokun-green uppercase">{{ $term->language }}</span>
                                @if($term->category)
                                    <span class="block mt-1 text-xs text-slate-400">{{ $term->category }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 hidden md:table-cell text-sm text-slate-600">{{ \Illuminate\Support\Str::limit($term->definition_fr, 90) }}</td>
                            <td class="px-6 py-4">
                                @if($term->is_active)
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">Visible</span>
                                @else
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600">Masqué</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex gap-2 flex-wrap">
                                    <a href="{{ route('admin.glossary.edit', $term) }}" class="px-3 py-1.5 bg-dokun-green text-white text-xs font-bold rounded-lg hover:bg-emerald-900 transition">Modifier</a>
                                    <form method="POST" action="{{ route('admin.glossary.toggle', $term) }}">
                                        @csrf @method('PATCH')
                                        <button class="px-3 py-1.5 text-xs font-bold rounded-lg transition {{ $term->is_active ? 'bg-amber-100 text-amber-700 hover:bg-amber-200' : 'bg-emerald-500 text-white hover:bg-emerald-600' }}">{{ $term->is_active ? 'Masquer' : 'Afficher' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.glossary.destroy', $term) }}" onsubmit="return confirm('Supprimer ce terme du glossaire ?');">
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
        <div class="px-6 py-4 border-t border-slate-100">{{ $terms->links() }}</div>
    @endif
</div>
@endsection
