@extends('admin.layouts.admin')

@section('title', $term->exists ? 'Modifier un terme' : 'Nouveau terme')
@section('page-title', $term->exists ? 'Modifier : ' . $term->local_term : 'Nouveau terme du glossaire')

@section('content')
<div class="max-w-3xl mx-auto">
    <a href="{{ route('admin.glossary.index') }}" class="inline-flex items-center gap-2 text-dokun-green hover:underline text-sm font-bold mb-6">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Retour au glossaire
    </a>

    @if($errors->any())
        <div class="mb-5 bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 text-sm">
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $term->exists ? route('admin.glossary.update', $term) : route('admin.glossary.store') }}" class="bg-white rounded-2xl border border-black/5 shadow-sm p-6 space-y-5">
        @csrf
        @if($term->exists) @method('PUT') @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Terme local *</label>
                <input type="text" name="local_term" value="{{ old('local_term', $term->local_term) }}" required placeholder="Ex : Kouabo" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                <x-input-error :messages="$errors->get('local_term')" class="mt-1.5"/>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Langue *</label>
                <select name="language" required class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                    @foreach(['fon', 'gun'] as $lang)
                        <option value="{{ $lang }}" {{ old('language', $term->language ?? 'fon') === $lang ? 'selected' : '' }}>{{ strtoupper($lang) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Prononciation (guide)</label>
                <input type="text" name="pronunciation" value="{{ old('pronunciation', $term->pronunciation) }}" placeholder="Ex : kou-a-bo" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Catégorie</label>
                <select name="category" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                    <option value="">Sans catégorie…</option>
                    @foreach(['greeting', 'commerce', 'craft', 'place', 'basic', 'politeness', 'direction', 'number'] as $cat)
                        <option value="{{ $cat }}" {{ old('category', $term->category) === $cat ? 'selected' : '' }}>{{ __('app.glossary_cat_'.$cat) }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Signification (FR) *</label>
                <textarea name="definition_fr" rows="3" required class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">{{ old('definition_fr', $term->definition_fr) }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Signification (EN)</label>
                <textarea name="definition_en" rows="3" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">{{ old('definition_en', $term->definition_en) }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Contexte d'usage (FR)</label>
                <textarea name="context_fr" rows="3" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">{{ old('context_fr', $term->context_fr) }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Contexte d'usage (EN)</label>
                <textarea name="context_en" rows="3" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">{{ old('context_en', $term->context_en) }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Exemple (FR)</label>
                <input type="text" name="example_fr" value="{{ old('example_fr', $term->example_fr) }}" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Exemple (EN)</label>
                <input type="text" name="example_en" value="{{ old('example_en', $term->example_en) }}" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Ordre d'affichage</label>
                <input type="number" name="sort_order" min="0" value="{{ old('sort_order', $term->sort_order ?? 0) }}" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
            </div>
            <div class="flex items-end pb-1">
                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $term->is_active ?? true) ? 'checked' : '' }} class="rounded border-gray-300 text-dokun-green focus:ring-dokun-green">
                    <span class="text-sm font-bold text-dokun-charcoal">Visible publiquement</span>
                </label>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-3 pt-2">
            <button type="submit" class="flex-1 py-3 bg-dokun-green text-white font-bold rounded-xl hover:bg-dokun-green/90 transition text-sm">{{ $term->exists ? 'Enregistrer' : 'Ajouter le terme' }}</button>
            <a href="{{ route('admin.glossary.index') }}" class="py-3 px-6 text-center border-2 border-gray-200 text-dokun-charcoal/60 font-bold rounded-xl hover:bg-gray-50 transition text-sm">Annuler</a>
        </div>
    </form>
</div>
@endsection
