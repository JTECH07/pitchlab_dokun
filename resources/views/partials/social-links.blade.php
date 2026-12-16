@php
$socialLinks = [
    ['icon' => 'facebook', 'label' => __('app.welcome_social_facebook'), 'url' => 'https://www.facebook.com/'],
    ['icon' => 'instagram', 'label' => __('app.welcome_social_instagram'), 'url' => 'https://www.instagram.com/'],
    ['icon' => 'tiktok', 'label' => __('app.welcome_social_tiktok'), 'url' => 'https://www.tiktok.com/'],
    ['icon' => 'youtube', 'label' => __('app.welcome_social_youtube'), 'url' => 'https://www.youtube.com/'],
    ['icon' => 'whatsapp', 'label' => __('app.welcome_social_whatsapp'), 'url' => route('contact')],
];
$linkClass = $linkClass ?? 'w-10 h-10 rounded-full bg-white/10 border border-white/15 flex items-center justify-center text-white hover:bg-[#C99424] hover:border-[#C99424] transition-colors';
$iconClass = $iconClass ?? 'w-4 h-4';
@endphp
{{-- Remplacez ces liens par vos comptes officiels. --}}
<div class="flex flex-wrap items-center gap-3">
    @foreach($socialLinks as $social)
        <a href="{{ $social['url'] }}" target="_blank" rel="noopener" aria-label="{{ $social['label'] }}" class="{{ $linkClass }}">
            <x-icon :name="$social['icon']" class="{{ $iconClass }}" />
        </a>
    @endforeach
</div>
