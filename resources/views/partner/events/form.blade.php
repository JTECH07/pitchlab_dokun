<x-app-layout>
<x-slot name="header">
    <div class="flex items-center justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-dokun-gold">Espace partenaire</p>
            <h1 class="font-serif text-3xl text-dokun-green">{{ $event->exists ? 'Modifier l\'événement' : 'Créer un événement' }}</h1>
        </div>
        <a href="{{ route('partner.events.index') }}" class="border border-black/10 bg-white px-4 py-2.5 rounded-xl font-bold text-sm hover:border-dokun-green transition">Retour</a>
    </div>
</x-slot>

@php
    $action = $event->exists ? route('partner.events.update', $event) : route('partner.events.store');
@endphp

<div class="py-8 bg-dokun-ivory dark:bg-[#17201D] min-h-[60vh]">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="bg-white rounded-3xl border border-black/5 p-6 md:p-8">
            @if($errors->any())
                <div class="mb-5 bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 text-sm">
                    <p class="font-bold mb-1">Merci de corriger les champs suivants :</p>
                    <ul class="list-disc pl-5 space-y-0.5">
                        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            @if($event->exists && $event->status === 'published')
                <div class="mb-5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-4 text-sm">
                    Cet événement est publié. Les modifications sont visibles immédiatement.
                </div>
            @endif

            <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-5">
                @csrf
                @if($event->exists) @method('PUT') @endif

                <div>
                    <label class="block text-sm font-bold text-dokun-charcoal mb-1.5">Titre de l'événement *</label>
                    <input type="text" name="title" value="{{ old('title', $event->title) }}" required
                        class="w-full rounded-xl border border-black/10 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-dokun-green">
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-dokun-charcoal mb-1.5">Catégorie</label>
                        <input type="text" name="category" value="{{ old('category', $event->category) }}" placeholder="Exposition, Festival, Atelier, Visite..."
                            class="w-full rounded-xl border border-black/10 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-dokun-green">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-dokun-charcoal mb-1.5">Tarif (FCFA)</label>
                        <input type="number" name="price" min="0" step="1" value="{{ old('price', $event->price ?? 0) }}"
                            class="w-full rounded-xl border border-black/10 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-dokun-green">
                        <p class="text-xs text-dokun-charcoal/50 mt-1">0 pour un événement gratuit.</p>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold text-dokun-charcoal mb-1.5">Description *</label>
                    <textarea name="description" rows="5" required
                        class="w-full rounded-xl border border-black/10 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-dokun-green">{{ old('description', $event->description) }}</textarea>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-dokun-charcoal mb-1.5">Lieu *</label>
                        <input type="text" name="location_name" value="{{ old('location_name', $event->location_name) }}" required placeholder="Musée, place, hôtel..."
                            class="w-full rounded-xl border border-black/10 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-dokun-green">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-dokun-charcoal mb-1.5">Ville *</label>
                        <input type="text" name="city" value="{{ old('city', $event->city ?: 'Porto-Novo') }}" required
                            class="w-full rounded-xl border border-black/10 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-dokun-green">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold text-dokun-charcoal mb-1.5">Adresse précise</label>
                    <textarea name="address" rows="2" class="w-full rounded-xl border border-black/10 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-dokun-green">{{ old('address', $event->address) }}</textarea>
                </div>

                <div class="grid sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-dokun-charcoal mb-1.5">Début *</label>
                        <input type="datetime-local" name="start_at" value="{{ old('start_at', $event->start_at?->format('Y-m-d\TH:i')) }}" required
                            class="w-full rounded-xl border border-black/10 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-dokun-green">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-dokun-charcoal mb-1.5">Fin</label>
                        <input type="datetime-local" name="end_at" value="{{ old('end_at', $event->end_at?->format('Y-m-d\TH:i')) }}"
                            class="w-full rounded-xl border border-black/10 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-dokun-green">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-dokun-charcoal mb-1.5">Capacité</label>
                        <input type="number" name="capacity" min="1" value="{{ old('capacity', $event->capacity) }}" placeholder="Illimité"
                            class="w-full rounded-xl border border-black/10 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-dokun-green">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold text-dokun-charcoal mb-1.5">Visuel de l'événement</label>
                    @if($event->exists && $event->image_path)
                        <img src="{{ $event->image_url }}" alt="" class="w-36 h-24 rounded-xl object-cover mb-3 border border-black/10">
                    @endif
                    <input type="file" name="image" accept="image/*"
                        class="block w-full text-sm text-dokun-charcoal/70 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:bg-dokun-green file:text-white file:font-bold file:text-sm hover:file:bg-emerald-900">
                    <p class="text-xs text-dokun-charcoal/50 mt-1">JPG, PNG ou WebP — 5 Mo maximum.</p>
                </div>

                <div class="flex flex-wrap gap-3 pt-2">
                    <button type="submit" class="bg-dokun-green text-white px-6 py-3 rounded-xl font-bold text-sm hover:bg-emerald-900 transition">
                        {{ $event->exists ? 'Enregistrer les modifications' : 'Soumettre à validation' }}
                    </button>
                    <a href="{{ route('partner.events.index') }}" class="border border-black/10 px-6 py-3 rounded-xl font-bold text-sm hover:bg-dokun-ivory transition">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
</x-app-layout>
