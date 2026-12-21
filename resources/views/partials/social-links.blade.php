@php
$socialConfig = (array) config('dokun.social_links', []);
$socialLinks = collect(['facebook', 'instagram', 'tiktok', 'youtube', 'whatsapp'])
    ->filter(fn ($key) => !empty($socialConfig[$key] ?? null))
    ->map(fn ($key) => [
        'icon' => $key,
        'label' => __('app.welcome_social_' . $key),
        'url' => $socialConfig[$key],
        'external' => true,
    ])
    ->values()
    ->all();
$socialLinks[] = [
    'icon' => 'message',
    'label' => __('app.welcome_social_contact'),
    'url' => route('contact'),
    'external' => false,
];
$linkClass = $linkClass ?? 'w-10 h-10 rounded-full bg-white/10 border border-white/15 flex items-center justify-center text-white hover:bg-[#C99424] hover:border-[#C99424] transition-colors';
$iconClass = $iconClass ?? 'w-4 h-4';
@endphp
<div class="flex flex-wrap items-center gap-3">
    @foreach($socialLinks as $social)
        <a href="{{ $social['url'] }}" @if($social['external']) target="_blank" rel="noopener noreferrer" @endif aria-label="{{ $social['label'] }}" class="{{ $linkClass }}">
            <x-icon :name="$social['icon']" class="{{ $iconClass }}" />
        </a>
    @endforeach
</div>
