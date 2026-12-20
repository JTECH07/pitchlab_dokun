<x-app-layout :title="$story->title . ' — ƉƆKUN Stories'">
<div class="pt-24 pb-16 bg-dokun-ivory dark:bg-[#17201D]">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

        @if(session('success'))
            <div class="mb-5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-4 font-semibold text-sm">{{ session('success') }}</div>
        @endif

        <nav class="text-xs font-semibold text-dokun-charcoal/50 mb-6 flex items-center gap-2 flex-wrap">
            <a href="{{ route('stories.index') }}" class="hover:text-dokun-green">{{ __('app.stories_back') }}</a>
            <span>/</span>
            <span class="text-dokun-charcoal/80">{{ $story->title }}</span>
        </nav>

        @if(!$story->is_published)
            <div class="mb-5 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl p-4 text-sm font-semibold">{{ __('app.stories_preview') }}</div>
        @endif

        {{-- En-tête de l'histoire --}}
        <header class="relative rounded-3xl overflow-hidden bg-dokun-green text-white mb-8">
            <img src="{{ $story->cover_url }}" alt="{{ $story->title }}" class="absolute inset-0 w-full h-full object-cover opacity-40">
            <div class="absolute inset-0 bg-gradient-to-t from-dokun-green via-dokun-green/60 to-transparent"></div>
            <div class="relative px-6 py-10 md:px-10 md:py-14">
                <div class="flex flex-wrap items-center gap-2 mb-4">
                    <span class="bg-dokun-gold text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full">{{ __('app.stories_badge') }}</span>
                    @if($story->savoirFaire)
                        <a href="{{ route('savoir-faire.show', $story->savoirFaire->slug) }}" class="bg-white/15 backdrop-blur text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full hover:bg-white/25 transition">{{ $story->savoirFaire->name }}</a>
                    @endif
                    @if($completed)
                        <span class="bg-emerald-500 text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full">{{ __('app.stories_completed_badge') }}</span>
                    @endif
                    <span class="bg-black/40 backdrop-blur text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full">{{ trans_choice('app.stories_scenes_count', $story->scenes->count()) }}</span>
                </div>
                <h1 class="font-serif text-3xl md:text-5xl leading-tight">{{ $story->title }}</h1>
                @if($story->summary)
                    <p class="text-white/80 mt-4 max-w-2xl">{{ $story->summary }}</p>
                @endif
                @if($story->artisan)
                    <p class="mt-5 text-sm">
                        <span class="text-white/60">{{ __('app.stories_with', ['name' => '']) }}</span>
                        <a href="{{ route('artisans.show', $story->artisan->id) }}" class="font-bold text-dokun-gold hover:underline">{{ trim($story->artisan->first_name.' '.$story->artisan->last_name) }}</a>
                        @if($story->artisan->professional_name)
                            <span class="text-white/60">· {{ $story->artisan->professional_name }}</span>
                        @endif
                    </p>
                @endif
            </div>
        </header>

        {{-- Lecteur BD interactive --}}
        <div class="flex items-center gap-3 mb-5">
            <div class="flex-1 h-2 bg-black/5 rounded-full overflow-hidden">
                <div id="scene-progress" class="h-full bg-gradient-to-r from-dokun-green to-dokun-gold rounded-full transition-all duration-500" style="width:0%"></div>
            </div>
            <span id="scene-counter" class="text-xs font-bold text-dokun-charcoal/50 uppercase tracking-wider whitespace-nowrap"></span>
        </div>

        <section class="bg-white rounded-3xl border border-black/5 shadow-sm overflow-hidden">
            <div id="scene-image-wrap" class="aspect-[16/9] bg-dokun-green/5">
                <img id="scene-image" src="" alt="" class="w-full h-full object-cover">
            </div>
            <div class="p-6 md:p-10">
                <h2 id="scene-title" class="font-serif text-2xl md:text-3xl text-dokun-green"></h2>
                <div id="scene-narrative" class="mt-4 text-dokun-charcoal/75 leading-relaxed whitespace-pre-line"></div>

                <div id="scene-audio-wrap" class="hidden mt-6">
                    <audio id="scene-audio" controls class="w-full"></audio>
                </div>

                {{-- Mot du jour --}}
                <div id="word-box" class="hidden mt-8 bg-dokun-green rounded-2xl p-5 text-white relative overflow-hidden">
                    <span class="text-[10px] font-bold uppercase tracking-widest text-dokun-gold">{{ __('app.stories_local_word') }}</span>
                    <div class="flex items-center justify-between gap-3 mt-1">
                        <div>
                            <span id="word-text" class="font-serif text-2xl md:text-3xl"></span>
                            <p id="word-translation" class="text-white/70 text-sm mt-1"></p>
                        </div>
                        <button type="button" id="btn-speak" class="flex-shrink-0 w-11 h-11 rounded-full bg-white/15 hover:bg-white/25 flex items-center justify-center transition" title="{{ __('app.stories_listen') }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 text-dokun-gold"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/></svg>
                        </button>
                    </div>
                </div>

                {{-- Mini-quiz --}}
                <div id="quiz-box" class="hidden mt-8 border-2 border-dashed border-dokun-gold/40 rounded-2xl p-5 md:p-6 bg-dokun-gold/5">
                    <span class="text-[10px] font-bold uppercase tracking-widest text-dokun-gold">{{ __('app.stories_quiz_title') }}</span>
                    <h3 id="quiz-question" class="font-serif text-xl text-dokun-charcoal mt-2"></h3>
                    <p class="text-xs text-dokun-charcoal/50 mt-1">{{ __('app.stories_quiz_hint') }}</p>
                    <div id="quiz-options" class="grid sm:grid-cols-2 gap-3 mt-4"></div>
                    <div id="quiz-feedback" class="hidden mt-4 px-4 py-3 rounded-xl font-bold text-sm"></div>
                </div>
            </div>
        </section>

        {{-- Navigation entre scènes --}}
        <div class="flex items-center justify-between gap-4 mt-6">
            <button type="button" id="btn-prev" class="px-6 py-3 rounded-xl font-bold text-sm bg-white border border-black/10 hover:bg-white/70 transition disabled:opacity-30 disabled:cursor-not-allowed">
                ← {{ __('app.stories_prev') }}
            </button>
            <div id="scene-dots" class="flex gap-1.5 flex-wrap justify-center"></div>
            <button type="button" id="btn-next" class="px-6 py-3 rounded-xl font-bold text-sm text-white transition shadow-lg bg-dokun-green hover:bg-emerald-900 disabled:opacity-40 disabled:cursor-not-allowed">
                {{ __('app.stories_next') }} →
            </button>
        </div>
        <p id="quiz-required" class="hidden text-center text-xs font-bold text-dokun-gold mt-3">{{ __('app.stories_quiz_required') }}</p>

        {{-- Panneau de fin --}}
        <section id="story-final" class="hidden mt-10 bg-white rounded-3xl border border-black/5 shadow-sm p-8 md:p-10 text-center">
            <x-icon name="trophy" class="w-16 h-16 mx-auto text-dokun-gold mb-4" />
            <h2 class="font-serif text-3xl text-dokun-green">{{ __('app.stories_finished_title') }}</h2>
            <p class="text-dokun-charcoal/60 mt-2">{{ __('app.stories_finished_sub') }}</p>
            <p id="story-points" class="hidden mt-4 inline-block px-4 py-1.5 rounded-full bg-dokun-gold/15 text-dokun-gold font-bold text-sm"></p>

            @guest
                <div class="mt-6 bg-dokun-ivory rounded-2xl p-5">
                    <p class="text-sm text-dokun-charcoal/70">{{ __('app.stories_login_save') }}</p>
                    <a href="{{ route('login') }}" class="inline-block mt-3 bg-dokun-gold text-white px-6 py-2.5 rounded-xl font-bold text-sm hover:bg-amber-600 transition">{{ __('app.stories_login_cta') }}</a>
                </div>
            @endguest

            @auth
                @if($completed)
                    <p class="mt-5 inline-block px-4 py-1.5 rounded-full bg-emerald-100 text-emerald-700 font-bold text-sm">{{ __('app.stories_completed_badge') }}</p>
                @else
                    <form id="complete-form" method="POST" action="{{ route('stories.complete', $story) }}" class="mt-6">
                        @csrf
                        <button type="submit" class="bg-dokun-green text-white px-8 py-3.5 rounded-xl font-bold text-sm hover:bg-emerald-900 transition shadow-lg">{{ __('app.stories_finish_book') }}</button>
                    </form>
                @endif
            @endauth

            {{-- Appel à l'action : vivre l'expérience --}}
            @if($story->artisan)
                <div class="mt-10 text-left border-t border-black/5 pt-8">
                    <h3 class="font-serif text-2xl text-dokun-green text-center">{{ __('app.stories_sale_title') }}</h3>
                    <p class="text-dokun-charcoal/60 text-center mt-1">{{ __('app.stories_sale_sub') }}</p>

                    @if($experiences->isNotEmpty())
                        <div class="grid sm:grid-cols-3 gap-4 mt-6">
                            @foreach($experiences as $experience)
                                <article class="border border-black/5 rounded-2xl overflow-hidden bg-dokun-ivory/60 flex flex-col">
                                    <img src="{{ $experience->image_url }}" alt="{{ $experience->title }}" loading="lazy" class="aspect-[16/10] w-full object-cover">
                                    <div class="p-4 flex flex-col flex-1">
                                        <h4 class="font-bold text-dokun-charcoal leading-snug">{{ $experience->title }}</h4>
                                        @if($experience->summary)
                                            <p class="text-xs text-dokun-charcoal/55 mt-1 line-clamp-2">{{ $experience->summary }}</p>
                                        @endif
                                        <div class="mt-auto pt-3 flex items-center justify-between gap-2">
                                            <span class="font-bold text-dokun-green text-sm">
                                                {{ number_format((float) $experience->price, 0, ',', ' ') }} FCFA
                                                @if($experience->duration_minutes)<span class="block text-[11px] font-semibold text-dokun-charcoal/45">{{ $experience->duration_minutes }} min</span>@endif
                                            </span>
                                            <a href="{{ route('payment.confirm', $experience->artisan_id) }}?experience_id={{ $experience->id }}" class="bg-dokun-gold text-white px-3.5 py-2 rounded-lg text-xs font-bold hover:bg-amber-600 transition whitespace-nowrap">{{ __('app.stories_book') }}</a>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif

                    <div class="text-center mt-6">
                        <a href="{{ route('artisans.show', $story->artisan->id) }}" class="inline-block text-dokun-green font-bold text-sm hover:underline">{{ __('app.stories_meet_artisan') }} →</a>
                    </div>
                </div>
            @endif
        </section>

        <div class="text-center mt-10">
            <a href="{{ route('stories.index') }}" class="text-dokun-gold font-semibold hover:underline">← {{ __('app.stories_back') }}</a>
        </div>
    </div>
</div>

<style>
@keyframes storyPop{from{opacity:0;transform:scale(.96)}to{opacity:1;transform:scale(1)}}
.pop-in{animation:storyPop .3s ease both;}
@keyframes storyShake{0%,100%{transform:translateX(0)}20%,60%{transform:translateX(-8px)}40%,80%{transform:translateX(8px)}}
.shake{animation:storyShake .4s ease;}
</style>

<script>
@php
$scenesJson = $story->scenes->map(fn ($scene) => [
    'title' => $scene->title,
    'narrative' => $scene->narrative,
    'image_url' => $scene->image_url,
    'audio_url' => $scene->audio_url,
    'local_word' => $scene->local_word,
    'local_translation' => $scene->local_translation,
    'quiz_question' => $scene->quiz_question,
    'quiz_options' => $scene->quiz_options,
    'quiz_answer' => $scene->quiz_answer,
])->values();
@endphp
const SCENES = @json($scenesJson);
const TOTAL = SCENES.length;
const IS_AUTH = {{ auth()->check() ? 'true' : 'false' }};
const ALREADY_COMPLETED = {{ $completed ? 'true' : 'false' }};
const COMPLETE_URL = '{{ route('stories.complete', $story->id) }}';
const CSRF = document.querySelector('meta[name="csrf-token"]').content;
const STR = {
    scene: @json(__('app.stories_scene')),
    next: @json(__('app.stories_next')),
    finish: @json(__('app.stories_finish_book')),
    correct: @json(__('app.stories_correct')),
    wrong: @json(__('app.stories_wrong')),
    points: @json(__('app.stories_points')),
};

let current = 0;
let maxReached = 0;
let solved = SCENES.map(() => false);
let finished = false;

const el = id => document.getElementById(id);

function hasQuiz(scene) {
    return !!(scene.quiz_question && Array.isArray(scene.quiz_options) && scene.quiz_options.length && scene.quiz_answer);
}

function canAdvance() {
    return !hasQuiz(SCENES[current]) || solved[current];
}

function shuffle(arr) {
    const a = [...arr];
    for (let i = a.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [a[i], a[j]] = [a[j], a[i]];
    }
    return a;
}

function renderDots() {
    const dots = el('scene-dots');
    dots.innerHTML = '';
    SCENES.forEach((scene, i) => {
        const d = document.createElement('button');
        d.type = 'button';
        d.className = 'h-2.5 rounded-full transition-all ' + (i === current ? 'w-7 bg-dokun-gold' : 'w-2.5 ' + (i <= maxReached ? 'bg-dokun-green/60 hover:bg-dokun-green' : 'bg-black/10 cursor-not-allowed'));
        d.disabled = i > maxReached;
        d.setAttribute('aria-label', STR.scene.replace(':current', i + 1).replace(':total', TOTAL));
        d.onclick = () => { if (i <= maxReached) { current = i; renderScene(); } };
        dots.appendChild(d);
    });
}

function renderScene() {
    const scene = SCENES[current];
    const audio = el('scene-audio');
    audio.pause();

    el('scene-counter').textContent = STR.scene.replace(':current', current + 1).replace(':total', TOTAL);
    el('scene-progress').style.width = ((current + 1) / TOTAL * 100) + '%';

    const imgWrap = el('scene-image-wrap');
    const img = el('scene-image');
    if (scene.image_url) {
        img.src = scene.image_url;
        img.alt = scene.title || '';
        imgWrap.classList.remove('hidden');
    } else {
        img.removeAttribute('src');
        imgWrap.classList.add('hidden');
    }

    el('scene-title').textContent = scene.title || '';
    el('scene-narrative').textContent = scene.narrative || '';

    const audioWrap = el('scene-audio-wrap');
    if (scene.audio_url) {
        audio.src = scene.audio_url;
        audioWrap.classList.remove('hidden');
    } else {
        audio.removeAttribute('src');
        audioWrap.classList.add('hidden');
    }

    const wordBox = el('word-box');
    if (scene.local_word) {
        el('word-text').textContent = scene.local_word;
        el('word-translation').textContent = scene.local_translation || '';
        wordBox.classList.remove('hidden');
    } else {
        wordBox.classList.add('hidden');
    }

    renderQuiz(scene);
    updateNav();
    renderDots();
}

function renderQuiz(scene) {
    const box = el('quiz-box');
    const feedback = el('quiz-feedback');
    feedback.classList.add('hidden');
    if (!hasQuiz(scene)) {
        box.classList.add('hidden');
        return;
    }
    box.classList.remove('hidden');
    el('quiz-question').textContent = scene.quiz_question;
    const container = el('quiz-options');
    container.innerHTML = '';
    shuffle(scene.quiz_options).forEach(option => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'px-5 py-3.5 rounded-xl border-2 border-black/10 bg-white font-bold text-sm text-left hover:border-dokun-gold hover:bg-dokun-gold/5 transition-all pop-in';
        btn.textContent = option;
        if (solved[current]) {
            btn.disabled = true;
            if (option === scene.quiz_answer) {
                btn.style.borderColor = '#10b981';
                btn.style.background = '#ecfdf5';
                btn.style.color = '#059669';
            }
        }
        btn.onclick = () => answerQuiz(btn, option, scene);
        container.appendChild(btn);
    });
    if (solved[current]) showFeedback(true);
}

function showFeedback(ok) {
    const feedback = el('quiz-feedback');
    feedback.textContent = ok ? STR.correct : STR.wrong;
    feedback.className = 'mt-4 px-4 py-3 rounded-xl font-bold text-sm ' + (ok
        ? 'bg-emerald-50 border border-emerald-200 text-emerald-800'
        : 'bg-red-50 border border-red-200 text-red-700');
}

function answerQuiz(btn, option, scene) {
    if (option === scene.quiz_answer) {
        solved[current] = true;
        btn.disabled = true;
        btn.style.borderColor = '#10b981';
        btn.style.background = '#ecfdf5';
        btn.style.color = '#059669';
        document.querySelectorAll('#quiz-options button').forEach(b => { b.disabled = true; });
        showFeedback(true);
        updateNav();
    } else {
        btn.classList.add('shake');
        btn.disabled = true;
        btn.style.borderColor = '#ef4444';
        btn.style.background = '#fef2f2';
        btn.style.color = '#dc2626';
        showFeedback(false);
    }
}

function updateNav() {
    const isLast = current === TOTAL - 1;
    el('btn-prev').disabled = current === 0;
    el('btn-next').disabled = !canAdvance() || finished;
    el('btn-next').textContent = isLast ? STR.finish : STR.next + ' →';
    el('quiz-required').classList.toggle('hidden', canAdvance());
}

function speakWord() {
    const word = SCENES[current]?.local_word;
    if (!word || !('speechSynthesis' in window)) return;
    speechSynthesis.cancel();
    const u = new SpeechSynthesisUtterance(word);
    u.lang = 'fr-FR';
    u.rate = 0.85;
    speechSynthesis.speak(u);
}

function showFinal(points) {
    finished = true;
    const panel = el('story-final');
    panel.classList.remove('hidden');
    if (points > 0) {
        const p = el('story-points');
        p.textContent = STR.points.replace(':points', points);
        p.classList.remove('hidden');
    }
    updateNav();
    panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

async function awardCompletion() {
    if (!IS_AUTH || ALREADY_COMPLETED) { showFinal(0); return; }
    try {
        const res = await fetch(COMPLETE_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
            body: JSON.stringify({}),
        });
        const data = await res.json().catch(() => ({}));
        showFinal(res.ok ? (data.points || 0) : 0);
    } catch (e) {
        el('complete-form')?.submit();
    }
}

el('btn-speak').addEventListener('click', speakWord);
el('btn-prev').addEventListener('click', () => {
    if (current > 0) { current--; renderScene(); }
});
el('btn-next').addEventListener('click', () => {
    if (!canAdvance() || finished) return;
    if (current === TOTAL - 1) {
        awardCompletion();
    } else {
        current++;
        maxReached = Math.max(maxReached, current);
        renderScene();
    }
});
el('complete-form')?.addEventListener('submit', async e => {
    e.preventDefault();
    await awardCompletion();
});

document.addEventListener('keydown', e => {
    if (e.key === 'ArrowRight' && canAdvance() && !finished) el('btn-next').click();
    if (e.key === 'ArrowLeft' && current > 0) { current--; renderScene(); }
});

renderScene();
</script>
</x-app-layout>
