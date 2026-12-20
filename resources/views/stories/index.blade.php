<x-app-layout :title="__('app.stories_title') . ' — ƉƆKUN Stories'">
<div class="pt-24 pb-16 bg-dokun-ivory dark:bg-[#17201D]">
    <section class="bg-dokun-green text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16">
            <span class="text-dokun-gold text-xs font-bold tracking-[0.2em] uppercase">{{ __('app.stories_badge') }}</span>
            <h1 class="font-serif text-4xl md:text-5xl mt-3">{{ __('app.stories_title') }}</h1>
            <p class="text-white/70 mt-4 max-w-2xl">{{ __('app.stories_hero_sub') }}</p>
        </div>
    </section>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        @if($stories->isEmpty())
            <div class="bg-white rounded-3xl p-14 text-center border border-black/5">
                <x-icon name="book-open" class="w-14 h-14 mx-auto text-dokun-gold mb-4" />
                <h2 class="font-serif text-2xl text-dokun-green">{{ __('app.stories_empty') }}</h2>
                <p class="text-dokun-charcoal/60 mt-2 max-w-md mx-auto">{{ __('app.stories_empty_sub') }}</p>
                <a href="{{ route('savoir-faire.index') }}" class="inline-block mt-6 bg-dokun-green text-white px-6 py-3 rounded-xl font-bold text-sm hover:bg-emerald-900 transition">{{ __('app.nav_savoir') }}</a>
            </div>
        @else
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($stories as $story)
                    <article class="bg-white rounded-3xl overflow-hidden border border-black/5 shadow-sm hover:shadow-xl transition-all duration-300 flex flex-col">
                        <a href="{{ route('stories.show', $story) }}" class="relative block aspect-[16/10] overflow-hidden bg-dokun-green/5">
                            <img src="{{ $story->cover_url }}" alt="{{ $story->title }}" loading="lazy" class="w-full h-full object-cover hover:scale-105 transition-transform duration-500">
                            @if($story->is_featured)
                                <span class="absolute top-3 left-3 bg-dokun-gold text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full">{{ __('app.stories_featured') }}</span>
                            @endif
                            <span class="absolute bottom-3 right-3 bg-black/60 text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full backdrop-blur">{{ trans_choice('app.stories_scenes_count', $story->scenes_count) }}</span>
                        </a>
                        <div class="p-5 flex flex-col flex-1">
                            @if($story->savoirFaire)
                                <span class="text-xs font-bold uppercase tracking-wider text-dokun-gold">{{ $story->savoirFaire->name }}</span>
                            @endif
                            <h3 class="font-serif text-xl text-dokun-charcoal mt-1.5 leading-snug">
                                <a href="{{ route('stories.show', $story) }}" class="hover:text-dokun-green transition">{{ $story->title }}</a>
                            </h3>
                            @if($story->summary)
                                <p class="text-sm text-dokun-charcoal/60 mt-2 line-clamp-3">{{ $story->summary }}</p>
                            @endif
                            <div class="mt-auto pt-4 flex items-center justify-between gap-3">
                                <span class="text-sm text-dokun-charcoal/60">
                                    @if($story->artisan)
                                        {{ __('app.stories_with', ['name' => trim($story->artisan->first_name.' '.$story->artisan->last_name)]) }}
                                    @endif
                                </span>
                                <a href="{{ route('stories.show', $story) }}" class="bg-dokun-green text-white px-4 py-2 rounded-xl text-xs font-bold hover:bg-emerald-900 transition whitespace-nowrap">{{ __('app.stories_read') }}</a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-10">{{ $stories->links() }}</div>
        @endif
    </div>
</div>
</x-app-layout>
