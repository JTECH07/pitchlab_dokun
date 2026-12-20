<x-app-layout :title="__('app.glossary_title') . ' — ƉƆKUN'">
<div class="pt-24 pb-16 bg-dokun-ivory dark:bg-[#17201D]">
    <section class="bg-dokun-green text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16">
            <span class="text-dokun-gold text-xs font-bold tracking-[0.2em] uppercase">{{ __('app.glossary_badge') }}</span>
            <h1 class="font-serif text-4xl md:text-5xl mt-3">{{ __('app.glossary_title') }}</h1>
            <p class="text-white/70 mt-4 max-w-2xl">{{ __('app.glossary_hero_sub') }}</p>

            <form method="GET" action="{{ route('glossary.index') }}" class="mt-8 grid sm:grid-cols-2 lg:grid-cols-4 gap-3 bg-white/10 border border-white/15 rounded-2xl p-3 backdrop-blur">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('app.glossary_search_placeholder') }}"
                    class="lg:col-span-2 bg-white/90 text-dokun-charcoal rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-dokun-gold">
                <select name="language" class="bg-white/90 text-dokun-charcoal rounded-xl px-4 py-3 text-sm">
                    <option value="">{{ __('app.glossary_all_languages') }}</option>
                    @foreach($languages as $lang)
                        <option value="{{ $lang }}" @selected(request('language') === $lang)>{{ __('app.glossary_lang_'.$lang) }}</option>
                    @endforeach
                </select>
                <select name="category" class="bg-white/90 text-dokun-charcoal rounded-xl px-4 py-3 text-sm">
                    <option value="">{{ __('app.glossary_all_categories') }}</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ __('app.glossary_cat_'.$cat) !== 'app.glossary_cat_'.$cat ? __('app.glossary_cat_'.$cat) : $cat }}</option>
                    @endforeach
                </select>
                <button class="sm:col-span-2 lg:col-span-4 bg-dokun-gold hover:bg-amber-600 text-white rounded-xl px-5 py-3 font-bold text-sm transition">{{ __('app.search') }}</button>
            </form>
        </div>
    </section>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        @if($terms->isEmpty())
            <div class="bg-white rounded-3xl p-14 text-center border border-black/5">
                <x-icon name="book-open" class="w-14 h-14 mx-auto text-dokun-gold mb-4" />
                <h2 class="font-serif text-2xl text-dokun-green">{{ __('app.glossary_empty') }}</h2>
                <p class="text-dokun-charcoal/60 mt-2">{{ __('app.glossary_empty_sub') }}</p>
            </div>
        @else
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach($terms as $term)
                    <article class="bg-white rounded-3xl border border-black/5 shadow-sm p-6 flex flex-col hover:shadow-lg transition-shadow">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="font-serif text-2xl text-dokun-green leading-tight">{{ $term->local_term }}</h3>
                                @if($term->pronunciation)
                                    <p class="text-sm text-dokun-charcoal/45 mt-0.5">[{{ $term->pronunciation }}]</p>
                                @endif
                            </div>
                            <button type="button" class="speak-term flex-shrink-0 w-10 h-10 rounded-full bg-dokun-green/5 hover:bg-dokun-green/15 flex items-center justify-center transition"
                                data-term="{{ $term->local_term }}" title="{{ __('app.glossary_listen') }}" aria-label="{{ __('app.glossary_listen') }}">
                                <x-icon name="volume" class="w-5 h-5 text-dokun-green" />
                            </button>
                        </div>

                        <div class="flex flex-wrap gap-1.5 mt-3">
                            <span class="bg-dokun-green/10 text-dokun-green text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full">{{ __('app.glossary_lang_'.$term->language) }}</span>
                            @if($term->category)
                                <span class="bg-dokun-gold/10 text-dokun-gold text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full">{{ __('app.glossary_cat_'.$term->category) !== 'app.glossary_cat_'.$term->category ? __('app.glossary_cat_'.$term->category) : $term->category }}</span>
                            @endif
                        </div>

                        <p class="font-bold text-dokun-charcoal mt-4">{{ $term->definition }}</p>

                        @if($term->context)
                            <p class="text-sm text-dokun-charcoal/60 mt-2"><span class="font-bold text-dokun-charcoal/80">{{ __('app.glossary_context') }} :</span> {{ $term->context }}</p>
                        @endif

                        @if($term->example)
                            <p class="text-sm italic text-dokun-charcoal/55 mt-3 border-l-2 border-dokun-gold/50 pl-3">« {{ $term->example }} »</p>
                        @endif
                    </article>
                @endforeach
            </div>
            <div class="mt-10">{{ $terms->links() }}</div>
        @endif
    </div>
</div>

<script>
document.querySelectorAll('.speak-term').forEach(function (btn) {
    btn.addEventListener('click', function () {
        if (!('speechSynthesis' in window)) return;
        speechSynthesis.cancel();
        var u = new SpeechSynthesisUtterance(btn.dataset.term);
        u.lang = 'fr-FR';
        u.rate = 0.8;
        speechSynthesis.speak(u);
    });
});
</script>
</x-app-layout>
