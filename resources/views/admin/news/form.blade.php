@extends('admin.layouts.admin')

@section('title', $post->exists ? 'Modifier une actualité' : 'Nouvelle actualité')
@section('page-title', $post->exists ? 'Modifier une actualité' : 'Nouvelle actualité')

@section('content')
<div class="max-w-3xl mx-auto">
    <a href="{{ route('admin.news.index') }}" class="inline-flex items-center gap-2 text-dokun-green hover:underline text-sm font-bold mb-6">← Retour aux actualités</a>

    @if($errors->any())
        <div class="mb-5 bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 text-sm">
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $post->exists ? route('admin.news.update', $post) : route('admin.news.store') }}" enctype="multipart/form-data" class="bg-white rounded-2xl border border-black/5 shadow-sm p-6 space-y-5">
        @csrf
        @if($post->exists) @method('PUT') @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Titre (FR) *</label>
                <input type="text" name="title_fr" value="{{ old('title_fr', $post->title_fr) }}" required class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Titre (EN)</label>
                <input type="text" name="title_en" value="{{ old('title_en', $post->title_en) }}" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Résumé (FR)</label>
                <textarea name="excerpt_fr" rows="3" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">{{ old('excerpt_fr', $post->excerpt_fr) }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Résumé (EN)</label>
                <textarea name="excerpt_en" rows="3" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">{{ old('excerpt_en', $post->excerpt_en) }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Étiquette</label>
                <input type="text" name="tag" value="{{ old('tag', $post->tag) }}" placeholder="Ex : Communauté" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Lien (chemin interne ou URL)</label>
                <input type="text" name="url" value="{{ old('url', $post->url) }}" placeholder="Ex : /moments" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Date de publication</label>
                <input type="datetime-local" name="published_at" value="{{ old('published_at', $post->published_at?->format('Y-m-d\TH:i')) }}" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Image</label>
                @if($post->image_path)
                    <img src="{{ $post->image_url }}" alt="" class="w-full h-28 object-cover rounded-xl border border-black/5 mb-2">
                @endif
                <input type="file" name="image" accept="image/*" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-bold file:bg-dokun-green file:text-white hover:file:bg-dokun-green/90 file:cursor-pointer">
                <p class="text-xs text-dokun-charcoal/40 mt-1">Laissez vide pour conserver l'image actuelle (ou un chemin existant sous public/).</p>
            </div>
            <div class="flex items-end pb-1">
                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $post->is_active ?? true) ? 'checked' : '' }} class="rounded border-gray-300 text-dokun-green focus:ring-dokun-green">
                    <span class="text-sm font-bold text-dokun-charcoal">Visible sur la welcome</span>
                </label>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Ordre</label>
                <input type="number" name="sort_order" min="0" value="{{ old('sort_order', $post->sort_order ?? 0) }}" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
            </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-3 pt-2">
            <button type="submit" class="flex-1 py-3 bg-dokun-green text-white font-bold rounded-xl hover:bg-dokun-green/90 transition text-sm">{{ $post->exists ? 'Enregistrer' : 'Créer l\'actualité' }}</button>
            <a href="{{ route('admin.news.index') }}" class="py-3 px-6 text-center border-2 border-gray-200 text-dokun-charcoal/60 font-bold rounded-xl hover:bg-gray-50 transition text-sm">Annuler</a>
        </div>
    </form>
</div>
@endsection
