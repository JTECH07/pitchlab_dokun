<x-app-layout :title="__('app.routes_title') . ' — ƉƆKUN'">
@php
    $fmtDuration = function ($minutes) {
        $minutes = (int) $minutes;
        if ($minutes <= 0) return null;
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;
        return $h > 0 ? ($m > 0 ? "{$h} h {$m}" : "{$h} h") : "{$m} min";
    };
@endphp
<div class="pt-24 pb-16 bg-dokun-ivory dark:bg-[#17201D]">
    <section class="bg-dokun-green text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16">
            <span class="text-dokun-gold text-xs font-bold tracking-[0.2em] uppercase">{{ __('app.routes_badge') }}</span>
            <h1 class="font-serif text-4xl md:text-5xl mt-3">{{ __('app.routes_title') }}</h1>
            <p class="text-white/70 mt-4 max-w-2xl">{{ __('app.routes_hero_sub') }}</p>
        </div>
    </section>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        @if($routes->isEmpty())
            <div class="bg-white rounded-3xl p-14 text-center border border-black/5">
                <x-icon name="compass" class="w-14 h-14 mx-auto text-dokun-gold mb-4" />
                <h2 class="font-serif text-2xl text-dokun-green">{{ __('app.routes_empty') }}</h2>
                <p class="text-dokun-charcoal/60 mt-2 max-w-md mx-auto">{{ __('app.routes_empty_sub') }}</p>
                <a href="{{ route('carte') }}" class="inline-block mt-6 bg-dokun-green text-white px-6 py-3 rounded-xl font-bold text-sm hover:bg-emerald-900 transition">{{ __('app.nav_carte') }}</a>
            </div>
        @else
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($routes as $route)
                    <article class="bg-white rounded-3xl overflow-hidden border border-black/5 shadow-sm hover:shadow-xl transition-all duration-300 flex flex-col">
                        <a href="{{ route('cultural-routes.show', $route) }}" class="relative block aspect-[16/10] overflow-hidden bg-dokun-green/5">
                            <img src="{{ $route->cover_url }}" alt="{{ $route->title }}" loading="lazy" class="w-full h-full object-cover hover:scale-105 transition-transform duration-500">
                            @if($route->is_featured)
                                <span class="absolute top-3 left-3 bg-dokun-gold text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full">{{ __('app.routes_featured') }}</span>
                            @endif
                            <span class="absolute bottom-3 right-3 bg-black/60 text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full backdrop-blur">{{ trans_choice('app.routes_steps_count', $route->steps_count) }}</span>
                        </a>
                        <div class="p-5 flex flex-col flex-1">
                            <h3 class="font-serif text-xl text-dokun-charcoal mt-1.5 leading-snug">
                                <a href="{{ route('cultural-routes.show', $route) }}" class="hover:text-dokun-green transition">{{ $route->title }}</a>
                            </h3>
                            @if($route->summary)
                                <p class="text-sm text-dokun-charcoal/60 mt-2 line-clamp-3">{{ $route->summary }}</p>
                            @endif
                            <div class="mt-auto pt-4 flex items-center justify-between gap-3">
                                <span class="text-sm text-dokun-charcoal/60">
                                    @if($d = $fmtDuration($route->total_duration_minutes)){{ $d }}@endif
                                </span>
                                <a href="{{ route('cultural-routes.show', $route) }}" class="bg-dokun-green text-white px-4 py-2 rounded-xl text-xs font-bold hover:bg-emerald-900 transition whitespace-nowrap">{{ __('app.routes_view') }}</a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-10">{{ $routes->links() }}</div>
        @endif
    </div>
</div>
</x-app-layout>
