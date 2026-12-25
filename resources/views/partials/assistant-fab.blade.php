{{-- Bouton flottant vers l'assistant IA ƉƆKUN (masqué sur la page assistant elle-même) --}}
@unless(request()->is('assistant'))
<a href="{{ route('assistant.index') }}"
   class="group fixed bottom-5 right-5 sm:bottom-6 sm:right-6 z-[70] flex items-center gap-2.5 rounded-full bg-dokun-green text-white pl-4 pr-4 sm:pl-5 sm:pr-5 py-3.5 shadow-2xl shadow-dokun-green/30 ring-1 ring-white/20 hover:bg-emerald-900 hover:scale-[1.04] active:scale-95 transition-all duration-300 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-dokun-gold/60"
   aria-label="{{ __('app.nav_assistant') }}">
    <span class="relative flex-shrink-0">
        <svg class="w-6 h-6 text-dokun-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m12 3-1.9 5.8a2 2 0 0 1-1.288 1.287L3 12l5.812 1.913A2 2 0 0 1 10.1 15.2L12 21l1.9-5.8a2 2 0 0 1 1.288-1.287L21 12l-5.812-1.913A2 2 0 0 1 13.9 8.8L12 3Z"/></svg>
        <span class="absolute -top-0.5 -right-0.5 flex h-2.5 w-2.5">
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-dokun-gold opacity-75"></span>
            <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-dokun-gold"></span>
        </span>
    </span>
    <span class="hidden sm:inline text-sm font-bold tracking-wide whitespace-nowrap">{{ __('app.nav_assistant') }}</span>
</a>
@endunless
