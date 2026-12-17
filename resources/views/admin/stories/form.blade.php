@extends('admin.layouts.admin')

@section('title', $story->exists ? 'Modifier une histoire' : 'Nouvelle histoire')
@section('page-title', $story->exists ? 'Modifier : ' . $story->title : 'Nouvelle histoire ƉƆKUN Stories')

@section('content')
<div class="max-w-4xl mx-auto">
    <a href="{{ route('admin.stories.index') }}" class="inline-flex items-center gap-2 text-dokun-green hover:underline text-sm font-bold mb-6">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Retour aux histoires
    </a>

    @if($errors->any())
        <div class="mb-5 bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 text-sm">
            <p class="font-bold mb-1">Veuillez corriger les erreurs ci-dessous :</p>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $story->exists ? route('admin.stories.update', $story) : route('admin.stories.store') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @if($story->exists) @method('PUT') @endif

        {{-- Métadonnées de l'histoire --}}
        <div class="bg-white rounded-2xl border border-black/5 shadow-sm p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Titre de l'histoire *</label>
                <input type="text" name="title" value="{{ old('title', $story->title) }}" required class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                <x-input-error :messages="$errors->get('title')" class="mt-1.5"/>
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Résumé</label>
                <textarea name="summary" rows="3" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">{{ old('summary', $story->summary) }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Artisan mis en scène</label>
                <select name="artisan_id" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                    <option value="">Aucun artisan…</option>
                    @if($story->artisan && !$artisans->contains('id', $story->artisan_id))
                        <option value="{{ $story->artisan_id }}" selected>{{ $story->artisan->first_name }} {{ $story->artisan->last_name }}</option>
                    @endif
                    @foreach($artisans as $a)
                        <option value="{{ $a->id }}" {{ old('artisan_id', $story->artisan_id) == $a->id ? 'selected' : '' }}>{{ $a->first_name }} {{ $a->last_name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Savoir-faire</label>
                <select name="savoir_faire_id" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                    <option value="">Aucun savoir-faire…</option>
                    @foreach($savoirFaires as $sf)
                        <option value="{{ $sf->id }}" {{ old('savoir_faire_id', $story->savoir_faire_id) == $sf->id ? 'selected' : '' }}>{{ $sf->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Langue</label>
                <select name="language" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                    @foreach(['fr', 'en'] as $lang)
                        <option value="{{ $lang }}" {{ old('language', $story->language ?? 'fr') === $lang ? 'selected' : '' }}>{{ strtoupper($lang) }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Image de couverture</label>
                @if($story->cover_image_path)
                    <img src="{{ media_url($story->cover_image_path) }}" alt="" class="w-full h-28 object-cover rounded-xl border border-black/5 mb-2">
                @endif
                <input type="file" name="cover" accept="image/*" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-bold file:bg-dokun-green file:text-white hover:file:bg-dokun-green/90 file:cursor-pointer">
                <x-input-error :messages="$errors->get('cover')" class="mt-1.5"/>
            </div>

            <div class="sm:col-span-2 flex flex-wrap gap-6">
                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" name="is_published" value="1" {{ old('is_published', $story->is_published) ? 'checked' : '' }} class="rounded border-gray-300 text-dokun-green focus:ring-dokun-green">
                    <span class="text-sm font-bold text-dokun-charcoal">Publiée</span>
                </label>
                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $story->is_featured) ? 'checked' : '' }} class="rounded border-gray-300 text-dokun-green focus:ring-dokun-green">
                    <span class="text-sm font-bold text-dokun-charcoal">À la une</span>
                </label>
            </div>
        </div>

        {{-- Scènes --}}
        @php
            $oldScenes = old('scenes');
            $sourceScenes = is_array($oldScenes) && count($oldScenes) ? $oldScenes : $scenes;
            $formScenes = collect($sourceScenes)->map(function ($scene) {
                $options = data_get($scene, 'quiz_options');
                return [
                    'title' => data_get($scene, 'title'),
                    'narrative' => data_get($scene, 'narrative'),
                    'local_word' => data_get($scene, 'local_word'),
                    'local_translation' => data_get($scene, 'local_translation'),
                    'quiz_question' => data_get($scene, 'quiz_question'),
                    'quiz_options_text' => is_array($options) ? implode("\n", $options) : (string) ($options ?? ''),
                    'quiz_answer' => data_get($scene, 'quiz_answer'),
                    'existing_image_path' => data_get($scene, 'existing_image_path') ?? data_get($scene, 'image_path'),
                    'existing_audio_path' => data_get($scene, 'existing_audio_path') ?? data_get($scene, 'audio_path'),
                    'image_path' => data_get($scene, 'image_path'),
                    'audio_path' => data_get($scene, 'audio_path'),
                ];
            })->values();
        @endphp

        <div id="scenes-wrap" class="space-y-5">
            @foreach($formScenes as $i => $scene)
                <div class="scene-block bg-white rounded-2xl border border-black/5 shadow-sm p-6" data-scene>
                    <div class="flex items-center justify-between mb-5">
                        <h3 class="font-serif text-xl text-dokun-green">Scène <span class="scene-number">{{ $i + 1 }}</span></h3>
                        <button type="button" class="remove-scene px-3 py-1.5 bg-red-50 text-red-600 text-xs font-bold rounded-lg hover:bg-red-100 transition">Retirer la scène</button>
                    </div>

                    <input type="hidden" name="scenes[{{ $i }}][existing_image_path]" value="{{ $scene['existing_image_path'] }}">
                    <input type="hidden" name="scenes[{{ $i }}][existing_audio_path]" value="{{ $scene['existing_audio_path'] }}">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Titre de la scène</label>
                            <input type="text" name="scenes[{{ $i }}][title]" value="{{ $scene['title'] }}" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Narration *</label>
                            <textarea name="scenes[{{ $i }}][narrative]" rows="5" required class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">{{ $scene['narrative'] }}</textarea>
                            <x-input-error :messages="$errors->get('scenes.'.$i.'.narrative')" class="mt-1.5"/>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Mot en langue locale</label>
                            <input type="text" name="scenes[{{ $i }}][local_word]" value="{{ $scene['local_word'] }}" placeholder="Ex : Ayikun" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Traduction du mot</label>
                            <input type="text" name="scenes[{{ $i }}][local_translation]" value="{{ $scene['local_translation'] }}" placeholder="Ex : L'argile, la terre qui se travaille" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Question du mini-quiz</label>
                            <input type="text" name="scenes[{{ $i }}][quiz_question]" value="{{ $scene['quiz_question'] }}" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Options (une par ligne)</label>
                            <textarea name="scenes[{{ $i }}][quiz_options]" rows="4" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">{{ $scene['quiz_options_text'] }}</textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Bonne réponse</label>
                            <input type="text" name="scenes[{{ $i }}][quiz_answer]" value="{{ $scene['quiz_answer'] }}" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                            <p class="text-xs text-dokun-charcoal/40 mt-1">Doit correspondre exactement à l'une des options ci-dessus.</p>
                            <x-input-error :messages="$errors->get('scenes.'.$i.'.quiz_answer')" class="mt-1.5"/>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Image de la scène</label>
                            @if($scene['image_path'])
                                <img src="{{ media_url($scene['image_path']) }}" alt="" class="w-full h-28 object-cover rounded-xl border border-black/5 mb-2">
                            @endif
                            <input type="file" name="scenes[{{ $i }}][image]" accept="image/*" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-bold file:bg-dokun-green file:text-white hover:file:bg-dokun-green/90 file:cursor-pointer">
                            <p class="text-xs text-dokun-charcoal/40 mt-1">Laissez vide pour conserver l'image actuelle.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Audio de la scène</label>
                            @if($scene['audio_path'])
                                <audio controls src="{{ media_url($scene['audio_path']) }}" class="w-full mb-2"></audio>
                            @endif
                            <input type="file" name="scenes[{{ $i }}][audio]" accept="audio/*" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-bold file:bg-dokun-green file:text-white hover:file:bg-dokun-green/90 file:cursor-pointer">
                            <p class="text-xs text-dokun-charcoal/40 mt-1">Narration audio (max 20 Mo). Laissez vide pour conserver l'audio actuel.</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <button type="button" id="add-scene" class="w-full py-3.5 border-2 border-dashed border-dokun-gold/60 text-dokun-gold font-bold text-sm rounded-2xl hover:bg-dokun-gold/5 transition">+ Ajouter une scène</button>

        <div class="flex flex-col sm:flex-row gap-3 pt-2 pb-10">
            <button type="submit" class="flex-1 py-3 bg-dokun-green text-white font-bold rounded-xl hover:bg-dokun-green/90 transition text-sm">{{ $story->exists ? 'Enregistrer les modifications' : 'Créer l\'histoire' }}</button>
            <a href="{{ route('admin.stories.index') }}" class="py-3 px-6 text-center border-2 border-gray-200 text-dokun-charcoal/60 font-bold rounded-xl hover:bg-gray-50 transition text-sm">Annuler</a>
        </div>
    </form>
</div>

<template id="scene-template">
    <div class="scene-block bg-white rounded-2xl border border-black/5 shadow-sm p-6" data-scene>
        <div class="flex items-center justify-between mb-5">
            <h3 class="font-serif text-xl text-dokun-green">Scène <span class="scene-number"></span></h3>
            <button type="button" class="remove-scene px-3 py-1.5 bg-red-50 text-red-600 text-xs font-bold rounded-lg hover:bg-red-100 transition">Retirer la scène</button>
        </div>
        <input type="hidden" name="scenes[__INDEX__][existing_image_path]" value="">
        <input type="hidden" name="scenes[__INDEX__][existing_audio_path]" value="">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Titre de la scène</label>
                <input type="text" name="scenes[__INDEX__][title]" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Narration *</label>
                <textarea name="scenes[__INDEX__][narrative]" rows="5" required class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm"></textarea>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Mot en langue locale</label>
                <input type="text" name="scenes[__INDEX__][local_word]" placeholder="Ex : Ayikun" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Traduction du mot</label>
                <input type="text" name="scenes[__INDEX__][local_translation]" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Question du mini-quiz</label>
                <input type="text" name="scenes[__INDEX__][quiz_question]" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Options (une par ligne)</label>
                <textarea name="scenes[__INDEX__][quiz_options]" rows="4" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm"></textarea>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Bonne réponse</label>
                <input type="text" name="scenes[__INDEX__][quiz_answer]" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                <p class="text-xs text-dokun-charcoal/40 mt-1">Doit correspondre exactement à l'une des options ci-dessus.</p>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Image de la scène</label>
                <input type="file" name="scenes[__INDEX__][image]" accept="image/*" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-bold file:bg-dokun-green file:text-white hover:file:bg-dokun-green/90 file:cursor-pointer">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Audio de la scène</label>
                <input type="file" name="scenes[__INDEX__][audio]" accept="audio/*" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-bold file:bg-dokun-green file:text-white hover:file:bg-dokun-green/90 file:cursor-pointer">
                <p class="text-xs text-dokun-charcoal/40 mt-1">Narration audio (max 20 Mo).</p>
            </div>
        </div>
    </div>
</template>
@endsection

@section('scripts')
<script>
(function () {
    const wrap = document.getElementById('scenes-wrap');
    const template = document.getElementById('scene-template');
    if (!wrap || !template) return;

    function reindex() {
        wrap.querySelectorAll('[data-scene]').forEach((block, i) => {
            const num = block.querySelector('.scene-number');
            if (num) num.textContent = i + 1;
            block.querySelectorAll('[name]').forEach(field => {
                field.name = field.name.replace(/scenes\[\d+\]/, 'scenes[' + i + ']');
            });
        });
        const removeBtns = wrap.querySelectorAll('.remove-scene');
        removeBtns.forEach(btn => { btn.disabled = wrap.querySelectorAll('[data-scene]').length <= 1; });
    }

    document.getElementById('add-scene').addEventListener('click', () => {
        const index = wrap.querySelectorAll('[data-scene]').length;
        const clone = template.content.cloneNode(true);
        clone.querySelectorAll('[name]').forEach(field => {
            field.name = field.name.replace('__INDEX__', index);
        });
        wrap.appendChild(clone);
        reindex();
        wrap.lastElementChild.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });

    wrap.addEventListener('click', e => {
        const btn = e.target.closest('.remove-scene');
        if (!btn || btn.disabled) return;
        btn.closest('[data-scene]').remove();
        reindex();
    });

    reindex();
})();
</script>
@endsection
