@extends('admin.layouts.admin')

@section('title', $route->exists ? 'Modifier un parcours' : 'Nouveau parcours')
@section('page-title', $route->exists ? 'Modifier : ' . $route->title : 'Nouveau parcours culturel')

@section('content')
<div class="max-w-4xl mx-auto">
    <a href="{{ route('admin.cultural-routes.index') }}" class="inline-flex items-center gap-2 text-dokun-green hover:underline text-sm font-bold mb-6">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Retour aux parcours
    </a>

    @if($errors->any())
        <div class="mb-5 bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 text-sm">
            <p class="font-bold mb-1">Veuillez corriger les erreurs ci-dessous :</p>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $route->exists ? route('admin.cultural-routes.update', $route) : route('admin.cultural-routes.store') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @if($route->exists) @method('PUT') @endif

        {{-- Métadonnées du parcours --}}
        <div class="bg-white rounded-2xl border border-black/5 shadow-sm p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Titre du parcours *</label>
                <input type="text" name="title" value="{{ old('title', $route->title) }}" required class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                <x-input-error :messages="$errors->get('title')" class="mt-1.5"/>
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Résumé</label>
                <textarea name="summary" rows="3" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">{{ old('summary', $route->summary) }}</textarea>
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Description</label>
                <textarea name="description" rows="4" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">{{ old('description', $route->description) }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Durée totale override (minutes)</label>
                <input type="number" min="0" name="duration_minutes" value="{{ old('duration_minutes', $route->duration_minutes) }}" placeholder="Vide = somme des étapes" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                <p class="text-xs text-dokun-charcoal/40 mt-1">Laissez vide pour calculer automatiquement depuis les étapes.</p>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Image de couverture</label>
                @if($route->cover_image_path)
                    <img src="{{ media_url($route->cover_image_path) }}" alt="" class="w-full h-28 object-cover rounded-xl border border-black/5 mb-2">
                @endif
                <input type="file" name="cover" accept="image/*" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-bold file:bg-dokun-green file:text-white hover:file:bg-dokun-green/90 file:cursor-pointer">
                <x-input-error :messages="$errors->get('cover')" class="mt-1.5"/>
            </div>

            <div class="sm:col-span-2 flex flex-wrap gap-6">
                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" name="is_published" value="1" {{ old('is_published', $route->is_published) ? 'checked' : '' }} class="rounded border-gray-300 text-dokun-green focus:ring-dokun-green">
                    <span class="text-sm font-bold text-dokun-charcoal">Publié</span>
                </label>
                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $route->is_featured) ? 'checked' : '' }} class="rounded border-gray-300 text-dokun-green focus:ring-dokun-green">
                    <span class="text-sm font-bold text-dokun-charcoal">À la une</span>
                </label>
            </div>
        </div>

        {{-- Étapes --}}
        @php
            $oldSteps = old('steps');
            $sourceSteps = is_array($oldSteps) && count($oldSteps) ? $oldSteps : $steps;
            $formSteps = collect($sourceSteps)->map(function ($step) {
                return [
                    'title' => data_get($step, 'title'),
                    'description' => data_get($step, 'description'),
                    'duration_minutes' => data_get($step, 'duration_minutes'),
                    'experience_id' => data_get($step, 'experience_id'),
                    'artisan_id' => data_get($step, 'artisan_id'),
                    'address' => data_get($step, 'address'),
                    'latitude' => data_get($step, 'latitude'),
                    'longitude' => data_get($step, 'longitude'),
                ];
            })->values();
        @endphp

        <div id="steps-wrap" class="space-y-5">
            @foreach($formSteps as $i => $step)
                <div class="step-block bg-white rounded-2xl border border-black/5 shadow-sm p-6" data-step>
                    <div class="flex items-center justify-between mb-5">
                        <h3 class="font-serif text-xl text-dokun-green">Étape <span class="step-number">{{ $i + 1 }}</span></h3>
                        <button type="button" class="remove-step px-3 py-1.5 bg-red-50 text-red-600 text-xs font-bold rounded-lg hover:bg-red-100 transition">Retirer l'étape</button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Titre de l'étape</label>
                            <input type="text" name="steps[{{ $i }}][title]" value="{{ $step['title'] }}" placeholder="Ex : Atelier poterie chez Koffi" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                            <x-input-error :messages="$errors->get('steps.'.$i.'.title')" class="mt-1.5"/>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Durée (minutes)</label>
                            <input type="number" min="0" name="steps[{{ $i }}][duration_minutes]" value="{{ $step['duration_minutes'] }}" placeholder="Vide = durée de l'expérience liée" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Expérience liée</label>
                            <select name="steps[{{ $i }}][experience_id]" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                                <option value="">Aucune expérience…</option>
                                @foreach($experiences as $exp)
                                    <option value="{{ $exp->id }}" {{ (string) $step['experience_id'] === (string) $exp->id ? 'selected' : '' }}>{{ $exp->title }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Artisan lié</label>
                            <select name="steps[{{ $i }}][artisan_id]" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                                <option value="">Aucun artisan…</option>
                                @foreach($artisans as $a)
                                    <option value="{{ $a->id }}" {{ (string) $step['artisan_id'] === (string) $a->id ? 'selected' : '' }}>{{ $a->first_name }} {{ $a->last_name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Description de l'étape</label>
                            <textarea name="steps[{{ $i }}][description]" rows="3" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">{{ $step['description'] }}</textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Adresse / lieu</label>
                            <input type="text" name="steps[{{ $i }}][address]" value="{{ $step['address'] }}" placeholder="Ex : Atelier Koffi, Catchi" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Latitude</label>
                                <input type="number" step="any" name="steps[{{ $i }}][latitude]" value="{{ $step['latitude'] }}" placeholder="Vide = coords artisan" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Longitude</label>
                                <input type="number" step="any" name="steps[{{ $i }}][longitude]" value="{{ $step['longitude'] }}" placeholder="Vide = coords artisan" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <button type="button" id="add-step" class="w-full py-3.5 border-2 border-dashed border-dokun-gold/60 text-dokun-gold font-bold text-sm rounded-2xl hover:bg-dokun-gold/5 transition">+ Ajouter une étape</button>

        <div class="flex flex-col sm:flex-row gap-3 pt-2 pb-10">
            <button type="submit" class="flex-1 py-3 bg-dokun-green text-white font-bold rounded-xl hover:bg-dokun-green/90 transition text-sm">{{ $route->exists ? 'Enregistrer les modifications' : 'Créer le parcours' }}</button>
            <a href="{{ route('admin.cultural-routes.index') }}" class="py-3 px-6 text-center border-2 border-gray-200 text-dokun-charcoal/60 font-bold rounded-xl hover:bg-gray-50 transition text-sm">Annuler</a>
        </div>
    </form>
</div>

<template id="step-template">
    <div class="step-block bg-white rounded-2xl border border-black/5 shadow-sm p-6" data-step>
        <div class="flex items-center justify-between mb-5">
            <h3 class="font-serif text-xl text-dokun-green">Étape <span class="step-number"></span></h3>
            <button type="button" class="remove-step px-3 py-1.5 bg-red-50 text-red-600 text-xs font-bold rounded-lg hover:bg-red-100 transition">Retirer l'étape</button>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Titre de l'étape</label>
                <input type="text" name="steps[__INDEX__][title]" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Durée (minutes)</label>
                <input type="number" min="0" name="steps[__INDEX__][duration_minutes]" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Expérience liée</label>
                <select name="steps[__INDEX__][experience_id]" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                    <option value="">Aucune expérience…</option>
                    @foreach($experiences as $exp)
                        <option value="{{ $exp->id }}">{{ $exp->title }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Artisan lié</label>
                <select name="steps[__INDEX__][artisan_id]" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                    <option value="">Aucun artisan…</option>
                    @foreach($artisans as $a)
                        <option value="{{ $a->id }}">{{ $a->first_name }} {{ $a->last_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Description de l'étape</label>
                <textarea name="steps[__INDEX__][description]" rows="3" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm"></textarea>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Adresse / lieu</label>
                <input type="text" name="steps[__INDEX__][address]" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Latitude</label>
                    <input type="number" step="any" name="steps[__INDEX__][latitude]" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-dokun-charcoal/50 mb-1.5">Longitude</label>
                    <input type="number" step="any" name="steps[__INDEX__][longitude]" class="w-full rounded-xl border-gray-200 bg-[#F8F6F0] focus:border-dokun-green focus:ring-dokun-green text-sm">
                </div>
            </div>
        </div>
    </div>
</template>
@endsection

@section('scripts')
<script>
(function () {
    const wrap = document.getElementById('steps-wrap');
    const template = document.getElementById('step-template');
    if (!wrap || !template) return;

    function reindex() {
        wrap.querySelectorAll('[data-step]').forEach((block, i) => {
            const num = block.querySelector('.step-number');
            if (num) num.textContent = i + 1;
            block.querySelectorAll('[name]').forEach(field => {
                field.name = field.name.replace(/steps\[\d+\]/, 'steps[' + i + ']');
            });
        });
        const removeBtns = wrap.querySelectorAll('.remove-step');
        removeBtns.forEach(btn => { btn.disabled = wrap.querySelectorAll('[data-step]').length <= 1; });
    }

    document.getElementById('add-step').addEventListener('click', () => {
        const index = wrap.querySelectorAll('[data-step]').length;
        const clone = template.content.cloneNode(true);
        clone.querySelectorAll('[name]').forEach(field => {
            field.name = field.name.replace('__INDEX__', index);
        });
        wrap.appendChild(clone);
        reindex();
        wrap.lastElementChild.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });

    wrap.addEventListener('click', e => {
        const btn = e.target.closest('.remove-step');
        if (!btn || btn.disabled) return;
        btn.closest('[data-step]').remove();
        reindex();
    });

    reindex();
})();
</script>
@endsection
