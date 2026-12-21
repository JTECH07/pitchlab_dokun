<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
 <meta charset="utf-8">
 <meta name="viewport" content="width=device-width, initial-scale=1">
 <title>{{ __('app.home_title') }} — ƉƆKUN</title>
 <meta name="csrf-token" content="{{ csrf_token() }}">
 <meta name="description" content="{{ __('app.exp_meta_description') }}">
 <meta property="og:type" content="website">
 <meta property="og:title" content="{{ __('app.home_title') }} — ƉƆKUN">
 <meta property="og:description" content="{{ __('app.exp_meta_description') }}">
 <meta property="og:image" content="{{ url('images/dokun_bg.jpeg') }}">
 <meta name="twitter:card" content="summary_large_image">
 <meta name="twitter:title" content="{{ __('app.home_title') }} — ƉƆKUN">
 <meta name="twitter:description" content="{{ __('app.exp_meta_description') }}">
 <meta name="twitter:image" content="{{ url('images/dokun_bg.jpeg') }}">
 <link rel="preconnect" href="https://fonts.bunny.net">
 <link href="https://fonts.bunny.net/css?family=dm-serif-display:400|manrope:400,600,700,800&display=swap" rel="stylesheet"/>
 <script src="https://cdn.tailwindcss.com"></script>
 <script>tailwind.config={darkMode:'class',theme:{extend:{colors:{dokun:{green:'#064E3B',gold:'#C99424',ivory:'#F8F6F0',charcoal:'#17201D'}},fontFamily:{sans:['Manrope','sans-serif'],serif:['"DM Serif Display"','serif']}}}}</script>
 <!-- Leaflet CSS -->
 <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
 <style>
 body{font-family:'Manrope',sans-serif;}
 h1,h2,.serif{font-family:'DM Serif Display',serif;}
 .slide{transition:opacity 1s ease, visibility 1s;}
 .slide:not(.active){visibility:hidden;}
 .slider-content{opacity:0;transform:translateY(20px);transition:all .8s ease .3s;}
 .slide.active .slider-content{opacity:1;transform:translateY(0);}
 .kente-stripe{background:repeating-linear-gradient(90deg,#064E3B 0 24px,#C99424 24px 32px,#17201D 32px 40px,#C99424 40px 48px);}
 .wax-pattern{background-image:url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' stroke='%23C99424' stroke-opacity='0.25'%3E%3Ccircle cx='30' cy='30' r='12'/%3E%3Ccircle cx='0' cy='0' r='8'/%3E%3Ccircle cx='60' cy='0' r='8'/%3E%3Ccircle cx='0' cy='60' r='8'/%3E%3Ccircle cx='60' cy='60' r='8'/%3E%3Cpath d='M30 18l10 12-10 12-10-12z'/%3E%3C/g%3E%3C/svg%3E");}
 @keyframes fadeUp{from{opacity:0;transform:translateY(24px)}to{opacity:1;transform:translateY(0)}}
 .fade-up{animation:fadeUp .7s ease both;}

 /* Illustrations « Comment ça marche » */
 @keyframes floatY{0%,100%{transform:translateY(0)}50%{transform:translateY(-8px)}}
 .illus-float{animation:floatY 4s ease-in-out infinite;}
 @keyframes pulseSoft{0%,100%{transform:scale(1);opacity:.9}50%{transform:scale(1.12);opacity:1}}
 .illus-pulse{animation:pulseSoft 2.6s ease-in-out infinite;transform-origin:center;transform-box:fill-box;}
 @keyframes popIn{0%{transform:scale(.6)}60%{transform:scale(1.08)}100%{transform:scale(1)}}
 .illus-pop{animation:popIn 1.4s ease infinite alternate;transform-origin:center;transform-box:fill-box;}
 @keyframes smoke{0%{opacity:.15;transform:translateY(3px)}50%{opacity:.8}100%{opacity:.15;transform:translateY(-5px)}}
 .illus-smoke{animation:smoke 2.4s ease-in-out infinite;transform-origin:center;transform-box:fill-box;}

 /* Révélation au scroll */
 .reveal{opacity:0;transform:translateY(28px);transition:all .7s cubic-bezier(.22,.61,.36,1);}
 .reveal.visible{opacity:1;transform:translateY(0);}

 /* Ken Burns : léger zoom sur l'image active du slider */
 @keyframes kenburns{0%{transform:scale(1)}100%{transform:scale(1.08)}}
 .slide.active img{animation:kenburns 7s ease-out forwards;}

 /* Cartes savoir-faire : lift + balayage lumineux */
 .sf-card{transition:transform .45s cubic-bezier(.22,1,.36,1),box-shadow .45s,border-color .45s;}
 .sf-card:hover{transform:translateY(-8px);box-shadow:0 24px 48px -16px rgba(6,78,59,.18);}
 .sf-card::after{content:'';position:absolute;top:0;left:-80%;width:55%;height:100%;background:linear-gradient(105deg,transparent,rgba(201,148,36,.14),transparent);transform:skewX(-20deg);transition:left .8s ease;pointer-events:none;}
 .sf-card:hover::after{left:135%;}

  /* Galerie terrain en défilement continu */
  .marquee{overflow:hidden;mask-image:linear-gradient(90deg,transparent,#000 8%,#000 92%,transparent);-webkit-mask-image:linear-gradient(90deg,transparent,#000 8%,#000 92%,transparent);}
  .no-scrollbar{scrollbar-width:none;-ms-overflow-style:none;}
  .no-scrollbar::-webkit-scrollbar{display:none;}
  .video-lang-btn.is-active{border-color:rgba(201,148,36,.6);background:rgba(201,148,36,.12);color:#fff;}
 .marquee__track{display:flex;gap:1.25rem;width:max-content;min-width:100%;}
 .marquee-left .marquee__track, .marquee-right .marquee__track{animation:marquee-scroll 42s linear infinite;}
 .marquee-right .marquee__track{animation-name:marquee-scroll-rtl;}
 .marquee:hover .marquee__track{animation-play-state:paused;}
 @media (prefers-reduced-motion: reduce){
 .marquee__track,.marquee-left .marquee__track,.marquee-right .marquee__track{animation:none !important;}
 .slide.active img{animation:none !important;}
 .kenburns{animation:none !important;}
 }
 @keyframes marquee-scroll{from{transform:translateX(0)}to{transform:translateX(-50%)}}
 @keyframes marquee-scroll-rtl{from{transform:translateX(-50%)}to{transform:translateX(0)}}

  /* Home map card styles */
  #home-map .leaflet-control-zoom { border: none !important; box-shadow: 0 2px 10px rgba(0,0,0,0.15) !important; border-radius: 10px !important; overflow: hidden; }
  #home-map .leaflet-control-zoom a { background: #1a1a1a !important; color: #ffffff !important; width: 32px !important; height: 32px !important; line-height: 32px !important; font-size: 16px !important; font-weight: 700 !important; border: none !important; }
  #home-map .leaflet-control-zoom a:hover { background: #333 !important; }
  #home-map .leaflet-control-zoom a:first-child { border-radius: 10px 10px 0 0 !important; }
  #home-map .leaflet-control-zoom a:last-child { border-radius: 0 0 10px 10px !important; }
  #home-map .leaflet-control-attribution { display: none !important; }

  .drop-marker {
  width: 28px; height: 36px;
  position: relative;
  }
  .drop-marker svg { width: 100%; height: 100%; } 
  .drop-marker .drop-shadow {
  position: absolute; bottom: -3px; left: 50%; transform: translateX(-50%);
  width: 14px; height: 6px; background: rgba(0,0,0,0.25); border-radius: 50%;
  filter: blur(2px);
  }

  /* ========== DARK MODE — homepage overrides ========== */
  /* Sections */
  html.dark #comment-ca-marche { background: #17201D !important; }
  html.dark #comment-ca-marche img { opacity: 0.05 !important; }
  html.dark #artisans { background: #1a2420 !important; }
  html.dark #terrain { background: #0f1a15 !important; }
  html.dark section.bg-white { background: #1e2a24 !important; }
  html.dark section.bg-\[\#F8F6F0\] { background: #1a2420 !important; }

  /* Headings */
  html.dark h2.text-\[\#064E3B\], html.dark .serif.text-\[\#064E3B\] { color: #6ee7b7 !important; }
  html.dark h3.text-\[\#064E3B\], html.dark h3.serif.text-\[\#064E3B\] { color: #6ee7b7 !important; }
  html.dark .text-\[\#064E3B\] { color: #6ee7b7 !important; }

  /* Body text */
  html.dark .text-\[\#17201D\] { color: #e2e8e0 !important; }
  html.dark .text-\[\#17201D\]\/60 { color: rgba(226,232,224,.6) !important; }
  html.dark .text-\[\#17201D\]\/70 { color: rgba(226,232,224,.7) !important; }
  html.dark p.text-\[\#17201D\]\/60 { color: rgba(226,232,224,.6) !important; }
  html.dark p.text-\[\#17201D\]\/70 { color: rgba(226,232,224,.7) !important; }

  /* Gold accents */
  html.dark .text-\[\#C99424\] { color: #fbbf24 !important; }

  /* Cards — "Comment ça marche" */
  html.dark .bg-white.rounded-2xl { background: #1e2a24 !important; }
  html.dark .bg-\[\#F8F6F0\] { background: #1e2a24 !important; }
  html.dark .bg-white { background: #1e2a24 !important; }
  html.dark .bg-\[\#F8F6F0\].rounded-2xl { background: #1e2a24 !important; }

  /* Badge step label */
  html.dark .bg-\[\#064E3B\].text-white { background: #047857 !important; }

  /* Cards border */
  html.dark .border-gray-100 { border-color: rgba(255,255,255,.08) !important; }

  /* Artisan cards */
  html.dark .bg-white.rounded-2xl.overflow-hidden.shadow-lg { background: #1e2a24 !important; }
  html.dark .bg-white\/95 { background: rgba(30,42,36,.95) !important; }

  /* Savoir-faire card icon box */
  html.dark .bg-white.rounded-2xl.flex.items-center.justify-center { background: #25332c !important; }

  /* "Pour qui" section */
  html.dark section.bg-\[\#064E3B\] { background: #047857 !important; }

  /* Stats bar */
  html.dark section.bg-\[\#064E3B\].text-white { background: #047857 !important; }

  /* Tabs in videos section */
  html.dark .bg-\[\#F8F6F0\].p-1\.5 { background: #1e2a24 !important; }
  html.dark .bg-\[\#17201D\].rounded-\[2rem\] { background: #0f1a15 !important; }

  /* Rejoin ecosystem cards */
  html.dark .bg-white.rounded-\[2rem\] { background: #1e2a24 !important; }

  /* Footer area */
  html.dark .bg-\[\#17201D\].rounded-2xl { background: #0f1a15 !important; }

  /* Generic fallback for all hardcoded whites */
  html.dark [class*="bg-white"] { background-color: #1e2a24 !important; }
  html.dark [class*="bg-[#F8F6F0]"] { background-color: #1e2a24 !important; }

  /* Generic fallback for all hardcoded dark text */
  html.dark [class*="text-[#17201D]"] { color: #e2e8e0 !important; }
  html.dark [class*="text-[#064E3B]"] { color: #6ee7b7 !important; }
</style>
</head>
<body class="antialiased bg-[#F8F6F0] dark:bg-[#17201D] text-[#17201D] dark:text-[#e2e8e0]">

{{-- Navbar partagée (transparente sur le hero, devient blanche au scroll) --}}
@include('partials.navbar', ['transparent' => true])

<!-- HERO SLIDER -->
<section id="hero" class="relative h-screen overflow-hidden bg-[#17201D]"><span id="contenu" tabindex="-1" class="sr-only"></span>
 <div id="slides-container" class="absolute inset-0">
 @php
 $slides = [
 ['img'=>'images/dokun_bg1.jpg','tag'=>__('app.welcome_slide1_tag'),'title'=>__('app.welcome_slide1_title'),'sub'=>__('app.welcome_slide1_sub'),'cta_label'=>__('app.welcome_slide1_cta'),'cta_url'=>route('carte'),'cta_style'=>'gold'],
 ['img'=>'images/tisserand.jpg','tag'=>__('app.welcome_slide2_tag'),'title'=>__('app.welcome_slide2_title'),'sub'=>__('app.welcome_slide2_sub'),'cta_label'=>__('app.welcome_slide2_cta'),'cta_url'=>route('artisans.index'),'cta_style'=>'green'],
 ['img'=>'images/forgeron.jpg','tag'=>__('app.welcome_slide3_tag'),'title'=>__('app.welcome_slide3_title'),'sub'=>__('app.welcome_slide3_sub'),'cta_label'=>__('app.welcome_slide3_cta'),'cta_url'=>route('savoir-faire.index'),'cta_style'=>'outline'],
 ['img'=>'images/dokun_bg3.jpg','tag'=>__('app.welcome_slide4_tag'),'title'=>__('app.welcome_slide4_title'),'sub'=>__('app.welcome_slide4_sub'),'cta_label'=>__('app.welcome_slide4_cta'),'cta_url'=>route('carte'),'cta_style'=>'gold'],
 ['img'=>'images/poterie_en_action.png','tag'=>__('app.welcome_slide5_tag'),'title'=>__('app.welcome_slide5_title'),'sub'=>__('app.welcome_slide5_sub'),'cta_label'=>__('app.welcome_slide5_cta'),'cta_url'=>route('experiences.index'),'cta_style'=>'green'],
 ];
 @endphp
 @foreach($slides as $i => $slide)
 <div class="slide absolute inset-0 w-full h-full {{ $i===0?'opacity-100 active':'opacity-0' }}">
 <img src="/{{ $slide['img'] }}" class="w-full h-full object-cover" alt="{{ $slide['tag'] }}" loading="eager">
 <div class="absolute inset-0 bg-gradient-to-b from-[#17201D]/65 via-[#17201D]/35 to-[#17201D]/80 pointer-events-none"></div>
 <div class="absolute inset-0 flex items-center justify-center pt-20 z-10">
 <div class="slider-content max-w-4xl mx-auto px-4 text-center text-white">
 <span class="inline-block py-1.5 px-4 rounded-full bg-[#C99424]/20 text-[#C99424] font-bold text-xs tracking-[0.2em] uppercase mb-6 border border-[#C99424]/30">{{ $slide['tag'] }}</span>
 <h1 class="serif text-5xl md:text-7xl mb-6 leading-tight" style="text-shadow:0 2px 28px rgba(23,32,29,.6)">{{ $slide['title'] }}</h1>
 <p class="text-white/90 text-lg md:text-xl max-w-2xl mx-auto mb-10 font-light leading-relaxed" style="text-shadow:0 1px 16px rgba(23,32,29,.7)">{{ $slide['sub'] }}</p>
 <a data-track="hero-{{ $i }}" href="{{ $slide['cta_url'] }}" class="{{ $slide['cta_style']==='gold' ? 'bg-[#C99424] text-white hover:bg-yellow-600 shadow-xl shadow-[#C99424]/20' : ($slide['cta_style']==='green' ? 'bg-[#064E3B] text-white hover:bg-[#064E3B]/90' : 'bg-white/10 border border-white/20 text-white hover:bg-white/20') }} px-8 py-4 rounded-full font-semibold transition-all inline-block">
 {{ $slide['cta_label'] }}
 </a>
 </div>
 </div>
 </div>
 @endforeach
 </div>
 <div class="absolute bottom-10 left-1/2 -translate-x-1/2 z-10 flex gap-3" id="dots">
 @foreach($slides as $i => $slide)
 <button onclick="goTo({{ $i }})" aria-label="Slide {{ $i + 1 }}" class="w-2.5 h-2.5 rounded-full transition-all duration-300 {{ $i===0?'bg-[#C99424]':'bg-white/30' }}"></button>
 @endforeach
 </div>
 <button type="button" id="slider-toggle" aria-pressed="false" aria-label="Pause" class="absolute bottom-8 right-6 z-10 w-10 h-10 rounded-full bg-white/10 border border-white/25 text-white text-xs font-bold backdrop-blur hover:bg-white/20 transition">❚❚</button>
</section>

<script>
 // Slider héros — autonome (la navbar partagée gère elle-même son menu/scroll)
 const slides=document.querySelectorAll('.slide'),dots=document.querySelectorAll('#dots button');
 let cur=0,timer,manualPaused=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
 function goTo(i){
 if(!slides.length) return;
 slides[cur].classList.remove('opacity-100','active');slides[cur].classList.add('opacity-0');
 dots[cur].classList.remove('bg-[#C99424]');dots[cur].classList.add('bg-white/30');
 cur=i;
 slides[cur].classList.remove('opacity-0');slides[cur].classList.add('opacity-100','active');
 dots[cur].classList.remove('bg-white/30');dots[cur].classList.add('bg-[#C99424]');
 startAuto();
 }
 function startAuto(){ if(manualPaused) return; clearInterval(timer); timer=setInterval(()=>goTo((cur+1)%slides.length),6000); }
 function stopAuto(){ clearInterval(timer); }
 const toggleBtn=document.getElementById('slider-toggle');
 function syncToggle(){ if(toggleBtn){ toggleBtn.textContent=manualPaused?'▶':'❚❚'; toggleBtn.setAttribute('aria-pressed', manualPaused?'true':'false'); } }
 toggleBtn?.addEventListener('click',()=>{ manualPaused=!manualPaused; syncToggle(); manualPaused?stopAuto():startAuto(); });
 const heroSection=document.getElementById('hero');
 heroSection?.addEventListener('mouseenter',stopAuto);
 heroSection?.addEventListener('mouseleave',startAuto);
 heroSection?.addEventListener('focusin',stopAuto);
 heroSection?.addEventListener('focusout',startAuto);
 syncToggle();
 startAuto();

</script>

<script>
 // Révélation au scroll — exécuté après le chargement du DOM complet
 document.addEventListener('DOMContentLoaded', () => {
 const io = new IntersectionObserver((entries)=>{
 entries.forEach(e=>{ if(e.isIntersecting){ e.target.classList.add('visible'); io.unobserve(e.target); } });
 },{threshold:.12, rootMargin:'0px 0px -40px 0px'});
 document.querySelectorAll('.reveal').forEach(el=>io.observe(el));
 // Sécurité : tout révéler si l'observer ne supporte pas le navigateur
 if (!('IntersectionObserver' in window)) {
 document.querySelectorAll('.reveal').forEach(el=>el.classList.add('visible'));
 }
 });
</script>

<!-- STATS BAR -->
<section class="bg-[#064E3B] text-white py-10" id="stats-section">
 <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-8 text-center">
 <div><div class="serif text-4xl text-[#C99424]"><span class="stat-counter" data-target="{{ $artisansCount }}">0</span>+</div><div class="text-white/70 text-sm mt-1 font-semibold uppercase tracking-wider">{{ __('app.welcome_stat_artisans') }}</div></div>
 <div><div class="serif text-4xl text-[#C99424]"><span class="stat-counter" data-target="{{ $categoriesCount }}">0</span>+</div><div class="text-white/70 text-sm mt-1 font-semibold uppercase tracking-wider">{{ __('app.welcome_stat_skills') }}</div></div>
 <div><div class="serif text-4xl text-[#C99424]"><span class="stat-counter" data-target="{{ $visitorCount }}">0</span>+</div><div class="text-white/70 text-sm mt-1 font-semibold uppercase tracking-wider">Visiteurs</div></div>
 <div><div class="serif text-4xl text-[#C99424]"><span class="stat-counter" data-target="1">0</span></div><div class="text-white/70 text-sm mt-1 font-semibold uppercase tracking-wider">{{ __('app.welcome_stat_pilot') }}</div></div>
 <div><div class="serif text-4xl text-[#C99424]"><span class="stat-counter" data-target="70">0</span>%</div><div class="text-white/70 text-sm mt-1 font-semibold uppercase tracking-wider">{{ __('app.welcome_stat_heritage') }}</div></div>
 <div><div class="serif text-4xl text-[#C99424]"><span class="stat-counter" data-target="30">0</span>%</div><div class="text-white/70 text-sm mt-1 font-semibold uppercase tracking-wider">Tourisme Culturel</div></div> 
 </div>
</section>

<script>
 document.addEventListener('DOMContentLoaded', () => {
 const counters = document.querySelectorAll('.stat-counter');
 const observer = new IntersectionObserver((entries) => {
 entries.forEach(entry => {
 if(entry.isIntersecting) {
 counters.forEach(counter => {
 const target = +counter.getAttribute('data-target');
 const duration = 2000;
 const step = Math.max(1, Math.ceil(target / (duration / 16)));
 let current = 0;
 const updateCounter = () => {
 current += step;
 if(current < target) {
 counter.innerText = current;
 requestAnimationFrame(updateCounter);
 } else {
 counter.innerText = target;
 }
 };
 updateCounter();
 });
 observer.unobserve(entry.target);
 }
 });
 }, { threshold: 0.5 });
 
 const statsSection = document.getElementById('stats-section');
 if (statsSection) observer.observe(statsSection);
 });
</script>

<!-- COMMENT ÇA MARCHE -->
<section id="comment-ca-marche" class="py-24 relative overflow-hidden bg-[#F8F6F0]">
 <img src="{{ url('images/tisserand.jpg') }}" class="absolute inset-0 w-full h-full object-cover opacity-[0.1] box-shadow" alt="" loading="lazy">
 <div class="absolute inset-0 wax-pattern opacity-30"></div>
 <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
 <div class="text-center mb-16 fade-up">
 <h2 class="serif text-4xl md:text-5xl text-[#064E3B] mb-4">{{ __('app.welcome_steps_title') }}</h2>
 <p class="text-[#17201D]/60 max-w-2xl mx-auto text-lg">{{ __('app.welcome_steps_sub') }}</p>
 <div class="h-1 w-20 bg-[#C99424] mx-auto mt-5"></div>
 </div>
 <div class="grid grid-cols-1 md:grid-cols-4 gap-8 relative">
 {{-- Ligne de connexion entre les étapes (desktop) --}}
 <div class="hidden md:block absolute top-24 left-[12%] right-[12%] h-0.5 bg-gradient-to-r from-[#C99424]/20 via-[#C99424]/50 to-[#C99424]/20" aria-hidden="true"></div>
 @php $steps = [
 ['num'=>'1','title'=>__('app.welcome_step1_title'),'desc'=>__('app.welcome_step1_desc'),'illus'=>'search'],
 ['num'=>'2','title'=>__('app.welcome_step2_title'),'desc'=>__('app.welcome_step2_desc'),'illus'=>'discover'],
 ['num'=>'3','title'=>__('app.welcome_step3_title'),'desc'=>__('app.welcome_step3_desc'),'illus'=>'reserve'],
 ['num'=>'4','title'=>__('app.welcome_step4_title'),'desc'=>__('app.welcome_step4_desc'),'illus'=>'live'],
 ]; @endphp
 @foreach($steps as $i => $step)
 <div class="relative bg-white rounded-2xl p-8 pt-10 text-center shadow-lg border border-gray-100 hover:-translate-y-2 hover:shadow-xl transition-all duration-300 reveal" style="transition-delay:{{ $i * 100 }}ms">
 <span class="absolute -top-4 left-1/2 -translate-x-1/2 px-4 py-1.5 bg-[#064E3B] text-white text-xs font-bold rounded-full shadow-md tracking-wider">{{ __('app.welcome_step_label') }} {{ $step['num'] }}</span>

 {{-- Illustration vectorielle animée --}}
 <div class="h-32 mb-5 flex items-center justify-center illus-float" style="animation-delay:{{ $i * 0.6 }}s">
 @if($step['illus'] === 'search')
 <svg viewBox="0 0 160 110" class="h-full w-auto" fill="none" role="img" aria-label="{{ __('app.welcome_illus_search') }}">
 <ellipse cx="80" cy="98" rx="46" ry="6" fill="#064E3B" opacity=".08"/>
 <rect x="30" y="18" width="70" height="52" rx="6" fill="#F8F6F0" stroke="#064E3B" stroke-width="2"/>
 <circle cx="52" cy="38" r="7" fill="#C99424" opacity=".85"/>
 <path d="M42 58l14-14 10 9 16-16 12 21" stroke="#064E3B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
 <circle cx="104" cy="62" r="17" fill="#fff" stroke="#C99424" stroke-width="4" class="illus-pulse"/>
 <path d="M117 74l13 13" stroke="#C99424" stroke-width="6" stroke-linecap="round"/>
 </svg>
 @elseif($step['illus'] === 'discover')
 <svg viewBox="0 0 160 110" class="h-full w-auto" fill="none" role="img" aria-label="{{ __('app.welcome_illus_discover') }}">
 <ellipse cx="80" cy="98" rx="46" ry="6" fill="#064E3B" opacity=".08"/>
 <rect x="44" y="12" width="72" height="86" rx="8" fill="#F8F6F0" stroke="#064E3B" stroke-width="2"/>
 <circle cx="80" cy="38" r="13" fill="#C99424" opacity=".9" class="illus-pulse"/>
 <path d="M60 60c4-9 11-13 20-13s16 4 20 13" stroke="#064E3B" stroke-width="2.5" stroke-linecap="round"/>
 <rect x="58" y="68" width="44" height="4.5" rx="2.25" fill="#064E3B" opacity=".55"/>
 <rect x="66" y="78" width="28" height="4.5" rx="2.25" fill="#064E3B" opacity=".3"/>
 </svg>
 @elseif($step['illus'] === 'reserve')
 <svg viewBox="0 0 160 110" class="h-full w-auto" fill="none" role="img" aria-label="{{ __('app.welcome_illus_reserve') }}">
 <ellipse cx="80" cy="98" rx="46" ry="6" fill="#064E3B" opacity=".08"/>
 <rect x="40" y="18" width="76" height="64" rx="8" fill="#F8F6F0" stroke="#064E3B" stroke-width="2"/>
 <path d="M40 34h76" stroke="#064E3B" stroke-width="2"/>
 <rect x="54" y="10" width="5" height="14" rx="2.5" fill="#C99424"/>
 <rect x="97" y="10" width="5" height="14" rx="2.5" fill="#C99424"/>
 <g class="illus-pop"><circle cx="102" cy="66" r="15" fill="#064E3B"/><path d="M95 66l5 5 10-10" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></g>
 <rect x="52" y="44" width="22" height="5" rx="2.5" fill="#C99424" opacity=".7"/>
 <rect x="52" y="56" width="30" height="5" rx="2.5" fill="#064E3B" opacity=".25"/>
 </svg>
 @else
 <svg viewBox="0 0 160 110" class="h-full w-auto" fill="none" role="img" aria-label="{{ __('app.welcome_illus_live') }}">
 <ellipse cx="80" cy="98" rx="46" ry="6" fill="#064E3B" opacity=".08"/>
 <path d="M46 84c0-22 12-36 34-36s34 14 34 36z" fill="#F8F6F0" stroke="#064E3B" stroke-width="2"/>
 <path d="M62 48c2-14 8-22 18-22s16 8 18 22" stroke="#C99424" stroke-width="2.5" stroke-linecap="round" class="illus-smoke"/>
 <path d="M70 26c1.5-5 4.5-8 10-8" stroke="#C99424" stroke-width="2.5" stroke-linecap="round" opacity=".55" class="illus-smoke"/>
 <circle cx="80" cy="66" r="9" fill="#C99424" opacity=".85" class="illus-pulse"/>
 <path d="M46 84c10 6 24 9 34 9s24-3 34-9" stroke="#064E3B" stroke-width="2"/>
 </svg>
 @endif
 </div>

 <h3 class="serif text-2xl text-[#064E3B] mb-3">{{ $step['title'] }}</h3>
 <p class="text-[#17201D]/70 text-sm leading-relaxed">{{ $step['desc'] }}</p>
 </div>
 @endforeach
 </div>
 </div>
</section>

<!-- SAVOIR-FAIRE -->
<section id="savoir-faire" class="py-24 bg-white">
 <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
 <div class="flex flex-col md:flex-row justify-between items-end mb-14 gap-6 fade-up">
 <div>
 <h2 class="serif text-4xl md:text-5xl text-[#064E3B] mb-3">{{ __('app.welcome_sf_title') }}</h2>
 <p class="text-[#17201D]/60 text-lg max-w-xl">{{ __('app.welcome_sf_sub') }}</p>
 <div class="h-1 w-20 bg-[#C99424] mt-5"></div>
 </div>
 <a href="{{ route('savoir-faire.index') }}" class="hidden md:inline-flex items-center gap-2 px-6 py-3 border-2 border-[#064E3B] text-[#064E3B] font-bold rounded-full hover:bg-[#064E3B] hover:text-white transition-colors">
 {{ __('app.welcome_see_all') }}
 </a>
 </div>
 <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
 @foreach($categories as $i => $cat)
 <a href="{{ route('savoir-faire.index') }}" class="sf-card group relative bg-[#F8F6F0] dark:bg-[#1e2a24] rounded-2xl p-8 border border-gray-100 dark:border-white/10 hover:border-[#C99424]/40 overflow-hidden reveal" style="transition-delay:{{ ($i % 3) * 120 }}ms">
 {{-- Barre accent animée --}}
 <span class="absolute top-0 left-0 h-1 w-0 bg-gradient-to-r from-[#064E3B] to-[#C99424] group-hover:w-full transition-all duration-500"></span>
 {{-- Motif wax au survol --}}
 <span class="absolute inset-0 wax-pattern opacity-0 group-hover:opacity-[0.07] transition-opacity duration-700 pointer-events-none"></span>
 {{-- Badge : artisans référencés --}}
 <span class="absolute top-5 right-5 inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white border border-[#064E3B]/15 text-[11px] font-bold text-[#064E3B] shadow-sm">
 <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-3.5 h-3.5"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
 {{ trans_choice('app.welcome_sf_artisan_count', $artisanCounts[$cat->id] ?? 0, ['count' => $artisanCounts[$cat->id] ?? 0]) }}
 </span>
 <div class="relative w-16 h-16 mb-6">
 <span class="absolute inset-0 rounded-2xl bg-gradient-to-br from-[#C99424]/25 to-transparent opacity-0 group-hover:opacity-100 group-hover:scale-125 transition-all duration-500"></span>
 <span class="relative w-16 h-16 bg-white rounded-2xl flex items-center justify-center text-[#064E3B] group-hover:bg-[#064E3B] group-hover:text-white transition-all duration-300 shadow-sm group-hover:shadow-lg group-hover:-rotate-6 group-hover:scale-110">
 <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
 </span>
 </div>
 <h3 class="serif text-2xl text-[#17201D] mb-3 group-hover:text-[#064E3B] transition-colors">{{ $cat->name }}</h3>
 <p class="text-[#17201D]/60 text-sm leading-relaxed mb-6">{{ $cat->description }}</p>
 <span class="text-[#C99424] font-bold text-xs uppercase tracking-wider inline-flex items-center gap-1 group-hover:gap-3 transition-all">{{ __('app.welcome_sf_discover') }}
 <svg class="w-4 h-4 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
 </span>
 </a>
 @endforeach
 </div>
 </div>
</section>

<!-- IMAGE CULTURELLE IMMERSIVE -->
<section class="relative h-80 overflow-hidden">
 <img src="{{ url('images/poterie_en_action.png') }}" class="w-full h-full object-cover" alt="{{ __('app.welcome_craft_action_alt') }}" onerror="this.src='{{ url('images/hero/tourisme_porto_novo.png') }}'">
 <div class="absolute inset-0 bg-[#064E3B]/75 flex items-center justify-center">
 <div class="text-center text-white px-4">
 <p class="serif text-3xl md:text-5xl mb-4">{!! __('app.welcome_quote') !!}</p>
 <span class="text-[#C99424] font-bold text-sm uppercase tracking-widest">{{ __('app.welcome_quote_label') }}</span>
 </div>
 </div>
</section>

<!-- VIDÉO EXPLICATIVE — COMMENTÉE : vidéos pas encore tournées (public/videos/ vide).
     Décommenter ce bloc quand les fichiers explication-fr/fon/gun.mp4 seront présents. -->
{{--
<section id="video" class="py-24 bg-[#17201D] relative overflow-hidden">
 <div class="absolute inset-0 wax-pattern opacity-25"></div>
 <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
 <div class="text-center mb-12 fade-up">
 <span class="inline-block mb-4 px-4 py-1.5 rounded-full border border-[#C99424]/40 bg-[#C99424]/10 text-[#C99424] text-xs font-bold uppercase tracking-[0.2em]">{{ __('app.welcome_video_badge') }}</span>
 <h2 class="serif text-4xl md:text-5xl text-white mb-4">{{ __('app.welcome_video_title') }}</h2>
 <p class="text-white/60 max-w-2xl mx-auto text-lg">{{ __('app.welcome_video_sub') }}</p>
 </div>
 @php
 $videoFiles = [
 'fr' => public_path('videos/explication-fr.mp4'),
 'fon' => public_path('videos/explication-fon.mp4'),
 'gun' => public_path('videos/explication-gun.mp4'),
 ];
 $hasVideo = collect($videoFiles)->contains(fn ($path) => file_exists($path));
 @endphp
 <div class="grid lg:grid-cols-3 gap-6 items-start">
 <div class="lg:col-span-2 rounded-[2rem] overflow-hidden border border-white/10 bg-black/40 shadow-2xl">
 @if($hasVideo)
 <video id="explication-video" class="w-full aspect-video bg-black" controls playsinline preload="metadata" poster="{{ url('images/hero/tourisme_porto_novo.png') }}">
 <source src="{{ url('videos/explication-fr.mp4') }}" type="video/mp4">
 </video>
 @else
 <div class="relative aspect-video">
 <img src="{{ url('images/hero/tourisme_porto_novo.png') }}" class="absolute inset-0 w-full h-full object-cover opacity-60" alt="">
 <div class="absolute inset-0 bg-gradient-to-t from-[#17201D] via-[#17201D]/40 to-transparent"></div>
 <div class="absolute inset-0 flex flex-col items-center justify-center text-center px-6">
 <div class="w-16 h-16 rounded-full bg-[#C99424] text-white flex items-center justify-center mb-5 shadow-xl">
 <svg class="w-7 h-7 ml-1" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
 </div>
 <p class="text-white text-lg font-semibold max-w-md">{{ __('app.welcome_video_unavailable') }}</p>
 <a href="{{ route('artisans.index') }}" class="mt-5 inline-flex items-center gap-2 px-6 py-3 bg-white text-[#064E3B] font-bold rounded-full hover:bg-[#F8F6F0] transition text-sm">{{ __('app.welcome_video_cta') }}</a>
 </div>
 </div>
 @endif
 </div>
 <div class="bg-white/5 border border-white/10 rounded-[2rem] p-6">
 <p class="text-[#C99424] text-xs font-bold uppercase tracking-[0.2em] mb-4">{{ __('app.welcome_video_choose') }}</p>
 <div class="space-y-3">
 @foreach([
 'fr' => __('app.welcome_video_lang_fr'),
 'fon' => __('app.welcome_video_lang_fon'),
 'gun' => __('app.welcome_video_lang_gun'),
 ] as $lang => $label)
 <button type="button" data-lang="{{ $lang }}" onclick="switchVideo('{{ $lang }}', this)" class="video-lang-btn w-full flex items-center justify-between gap-3 px-5 py-4 rounded-xl border border-white/10 text-white/80 hover:border-[#C99424]/50 hover:bg-white/10 transition {{ $loop->first ? 'is-active' : '' }}">
 <span class="font-semibold">{{ $label }}</span>
 <span class="text-[10px] font-bold uppercase tracking-wider text-[#C99424]">{{ $lang }}</span>
 </button>
 @endforeach
 </div>
 <p class="text-white/40 text-xs leading-relaxed mt-5">{{ __('app.welcome_video_hint') }}</p>
 </div>
 </div>
 </div>
</section>
--}}

<!-- ARTISANS -->
<section id="artisans" class="py-24 bg-[#F8F6F0]">
 <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
 <div class="flex flex-col md:flex-row justify-between items-end mb-14 gap-6 fade-up">
 <div>
 <h2 class="serif text-4xl md:text-5xl text-[#064E3B] mb-3">{{ __('app.welcome_artisans_title') }}</h2>
 <p class="text-[#17201D]/60 text-lg max-w-xl">{{ __('app.welcome_artisans_sub') }}</p>
 <div class="h-1 w-20 bg-[#C99424] mt-5"></div>
 </div>
 <a href="{{ route('artisans.index') }}" class="hidden md:inline-flex items-center gap-2 px-6 py-3 border-2 border-[#064E3B] text-[#064E3B] font-bold rounded-full hover:bg-[#064E3B] hover:text-white transition-colors">
 {{ __('app.welcome_explore_directory') }}
 </a>
 </div>
 <div class="relative">
 <div id="artisans-track" class="no-scrollbar flex gap-6 overflow-x-auto snap-x snap-mandatory scroll-smooth pb-4">
 @foreach($artisans as $artisan)
 <a href="{{ route('artisans.show', $artisan->id) }}" class="snap-start shrink-0 w-[85%] sm:w-[48%] lg:w-[31%] bg-white rounded-2xl overflow-hidden shadow-lg border border-gray-100 group hover:-translate-y-1 transition-all duration-300 block">
 <div class="h-64 relative overflow-hidden">
 <img src="{{ $artisan->image_url }}" alt="{{ $artisan->first_name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
 <div class="absolute top-4 left-4 bg-white/95 px-3 py-1.5 rounded-lg text-xs font-bold text-[#064E3B]">{{ $artisan->address }}</div>
 </div>
 <div class="p-7">
 <h3 class="serif text-2xl text-[#17201D] mb-1 group-hover:text-[#064E3B] transition-colors">{{ $artisan->first_name }} {{ $artisan->last_name }}</h3>
 <p class="text-[#C99424] text-xs font-bold uppercase tracking-wider mb-4">{{ $artisan->professional_name ?? __('app.welcome_master_artisan') }}</p>
 <p class="text-[#17201D]/60 text-sm leading-relaxed line-clamp-2 mb-6">"{{ $artisan->description }}"</p>
 <div class="flex flex-wrap gap-2">
 @foreach($artisan->savoirFaires as $sf)
 <span class="px-2.5 py-1 bg-[#F8F6F0] text-[#C99424] text-[10px] font-bold uppercase tracking-wider rounded border border-[#C99424]/20">{{ $sf->name }}</span>
 @endforeach
 </div>
 </div>
 </a>
 @endforeach
 </div>
 <div class="flex justify-center gap-3 mt-6 md:justify-end">
 <button type="button" onclick="scrollTrack('artisans-track', -1)" aria-label="{{ __('app.welcome_carousel_prev') }}" class="w-11 h-11 rounded-full border-2 border-[#064E3B]/20 text-[#064E3B] flex items-center justify-center hover:bg-[#064E3B] hover:text-white hover:border-[#064E3B] transition-colors">
 <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
 </button>
 <button type="button" onclick="scrollTrack('artisans-track', 1)" aria-label="{{ __('app.welcome_carousel_next') }}" class="w-11 h-11 rounded-full border-2 border-[#064E3B]/20 text-[#064E3B] flex items-center justify-center hover:bg-[#064E3B] hover:text-white hover:border-[#064E3B] transition-colors">
 <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
 </button>
 </div>
 </div>
 <div class="text-center mt-10 md:hidden">
 <a href="{{ route('artisans.index') }}" class="inline-flex items-center gap-2 px-8 py-4 border-2 border-[#064E3B] text-[#064E3B] font-bold rounded-full hover:bg-[#064E3B] hover:text-white transition-colors">{{ __('app.welcome_explore_directory') }}</a>
 </div>
 </div>
</section>

<!-- SAVOIR-FAIRE À LA UNE -->
<section class="py-24 bg-white">
 <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
 <div class="flex flex-col md:flex-row justify-between items-end mb-12 gap-6 fade-up">
 <div>
 <span class="text-[#C99424] text-xs font-bold uppercase tracking-[0.2em]">{{ __('app.welcome_featured_sf_badge') }}</span>
 <h2 class="serif text-4xl md:text-5xl text-[#064E3B] mt-3 mb-3">{{ __('app.welcome_featured_sf_title') }}</h2>
 <p class="text-[#17201D]/60 text-lg max-w-xl">{{ __('app.welcome_featured_sf_sub') }}</p>
 <div class="h-1 w-20 bg-[#C99424] mt-5"></div>
 </div>
 <a href="{{ route('savoir-faire.index') }}" class="hidden md:inline-flex items-center gap-2 px-6 py-3 border-2 border-[#064E3B] text-[#064E3B] font-bold rounded-full hover:bg-[#064E3B] hover:text-white transition-colors">
 {{ __('app.welcome_featured_sf_cta') }}
 </a>
 </div>
 <div class="relative">
 <div id="sf-track" class="no-scrollbar flex gap-6 overflow-x-auto snap-x snap-mandatory scroll-smooth pb-4">
 @foreach($featuredSavoirFaires as $sf)
 <a href="{{ route('savoir-faire.show', $sf->slug) }}" class="snap-start shrink-0 w-[85%] sm:w-[48%] lg:w-[31%] group relative bg-[#F8F6F0] rounded-2xl overflow-hidden border border-gray-100 hover:border-[#C99424]/40 hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
 <div class="h-44 overflow-hidden relative">
 <img src="{{ $sf->image_url }}" alt="{{ $sf->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
 <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent"></div>
 <span class="absolute bottom-4 left-4 text-white text-[10px] font-bold uppercase tracking-wider">{{ $sf->category?->name }}</span>
 </div>
 <div class="p-6">
 <h3 class="serif text-xl text-[#17201D] mb-2 group-hover:text-[#064E3B] transition-colors">{{ $sf->name }}</h3>
 <p class="text-[#17201D]/60 text-sm leading-relaxed line-clamp-2 mb-4">{{ \Illuminate\Support\Str::limit($sf->description, 120) }}</p>
 <span class="text-[#C99424] font-bold text-xs uppercase tracking-wider inline-flex items-center gap-1 group-hover:gap-3 transition-all">{{ __('app.welcome_sf_discover') }} →</span>
 </div>
 </a>
 @endforeach
 </div>
 <div class="flex justify-center gap-3 mt-6 md:justify-end">
 <button type="button" onclick="scrollTrack('sf-track', -1)" aria-label="{{ __('app.welcome_carousel_prev') }}" class="w-11 h-11 rounded-full border-2 border-[#064E3B]/20 text-[#064E3B] flex items-center justify-center hover:bg-[#064E3B] hover:text-white hover:border-[#064E3B] transition-colors">
 <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
 </button>
 <button type="button" onclick="scrollTrack('sf-track', 1)" aria-label="{{ __('app.welcome_carousel_next') }}" class="w-11 h-11 rounded-full border-2 border-[#064E3B]/20 text-[#064E3B] flex items-center justify-center hover:bg-[#064E3B] hover:text-white hover:border-[#064E3B] transition-colors">
 <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
 </button>
 </div>
 </div>
 <div class="text-center mt-10 md:hidden">
 <a href="{{ route('savoir-faire.index') }}" class="inline-flex items-center gap-2 px-8 py-4 border-2 border-[#064E3B] text-[#064E3B] font-bold rounded-full hover:bg-[#064E3B] hover:text-white transition-colors">{{ __('app.welcome_featured_sf_cta') }}</a>
 </div>
 </div>
</section>

<!-- GALERIE TERRAIN -->
<section id="terrain" class="py-24 bg-[#17201D] relative overflow-hidden">
 <div class="absolute inset-0 wax-pattern opacity-25"></div>
 <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
 <div class="text-center mb-14 fade-up">
 <h2 class="serif text-4xl md:text-5xl text-white mb-3">{{ __('app.welcome_terrain_title') }}</h2>
 <p class="text-white/60 text-lg max-w-2xl mx-auto">{{ __('app.welcome_terrain_sub') }}</p>
 <div class="h-1 w-20 bg-[#C99424] mx-auto mt-5"></div>
 </div>
 @php
 $galleryTiles = [
 ['img'=>'images/van2.jpeg', 'label'=>__('app.welcome_gal_1')],
 ['img'=>'images/d1.jpeg', 'label'=>__('app.welcome_gal_2')],
 ['img'=>'images/drum.jpg', 'label'=>__('app.welcome_gal_3')],
 ['img'=>'images/d2.jpeg', 'label'=>__('app.welcome_gal_4')],
 ['img'=>'images/van1.jpeg', 'label'=>__('app.welcome_gal_5')],
 ['img'=>'images/dokun_terrain.jpeg','label'=>__('app.welcome_gal_6')],
 ['img'=>'images/d3.jpeg', 'label'=>__('app.welcome_gal_7')],
 ['img'=>'images/van3.jpeg', 'label'=>__('app.welcome_gal_8')],
 ['img'=>'images/d4.jpeg', 'label'=>__('app.welcome_gal_9')],
 ];
 $rowA = array_slice($galleryTiles, 0, 5);
 $rowB = array_slice($galleryTiles, 5, 4);
 @endphp
 <div class="space-y-5 relative z-10">
 {{-- Range 1 : défilement droite → gauche --}}
 <div class="marquee marquee-left">
 <div class="marquee__track">
 @foreach(array_merge($rowA, $rowA) as $tile)
 <div class="marquee__item group relative w-72 h-52 shrink-0 rounded-2xl overflow-hidden">
 <img src="{{ url($tile['img']) }}" alt="{{ $tile['label'] }}" loading="lazy"
 class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-700">
 <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-transparent to-transparent opacity-80 group-hover:opacity-95 transition-opacity duration-500"></div>
 <span class="absolute bottom-4 left-4 text-white text-sm font-bold drop-shadow">{{ $tile['label'] }}</span>
 <span class="absolute top-3 left-3 w-8 h-0.5 bg-[#C99424]"></span>
 </div>
 @endforeach
 </div>
 </div>
 {{-- Range 2 : défilement gauche → droite --}}
 <div class="marquee marquee-right">
 <div class="marquee__track">
 @foreach(array_merge($rowB, $rowB) as $tile)
 <div class="marquee__item group relative w-72 h-52 shrink-0 rounded-2xl overflow-hidden">
 <img src="{{ url($tile['img']) }}" alt="{{ $tile['label'] }}" loading="lazy"
 class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-700">
 <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-transparent to-transparent opacity-80 group-hover:opacity-95 transition-opacity duration-500"></div>
 <span class="absolute bottom-4 left-4 text-white text-sm font-bold drop-shadow">{{ $tile['label'] }}</span>
 <span class="absolute top-3 left-3 w-8 h-0.5 bg-[#C99424]"></span>
 </div>
 @endforeach
 </div>
 </div>
 </div>
 </div>
</section>

<!-- POUR QUI ? -->
<section class="py-24 bg-[#064E3B] text-white relative overflow-hidden">
 <img src="{{ url('images/vannerie.jpg') }}" class="absolute inset-0 w-full h-full object-cover opacity-15" alt="" loading="lazy">
 <div class="absolute inset-0 wax-pattern opacity-40"></div>
 <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
 <div class="text-center mb-16 fade-up">
 <h2 class="serif text-4xl md:text-5xl mb-4">{{ __('app.welcome_forwho_title') }}</h2>
 <div class="h-1 w-20 bg-[#C99424] mx-auto mt-5"></div>
 </div>
 <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-6">
 @php $publics = [
 ['label'=>__('app.welcome_pub_artisans'),'desc'=>__('app.welcome_pub_artisans_desc')],
 ['label'=>__('app.welcome_pub_tourists'),'desc'=>__('app.welcome_pub_tourists_desc')],
 ['label'=>__('app.welcome_pub_guides'),'desc'=>__('app.welcome_pub_guides_desc')],
 ['label'=>__('app.welcome_pub_schools'),'desc'=>__('app.welcome_pub_schools_desc')],
 ['label'=>__('app.welcome_pub_researchers'),'desc'=>__('app.welcome_pub_researchers_desc')],
 ['label'=>__('app.welcome_pub_partners'),'desc'=>__('app.welcome_pub_partners_desc')],
 ]; @endphp
 @foreach($publics as $pub)
 <div class="text-center bg-white/10 rounded-2xl p-6 hover:bg-white/20 transition-colors">
 <div class="w-10 h-10 rounded-full border border-[#C99424]/50 flex items-center justify-center mx-auto mb-3"><svg class="w-5 h-5 text-[#C99424]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 12a4 4 0 100-8 4 4 0 000 8zm7 9a7 7 0 00-14 0"/></svg></div>
 <h3 class="font-bold text-lg mb-2 text-[#C99424]">{{ $pub['label'] }}</h3>
 <p class="text-white/70 text-xs leading-relaxed">{{ $pub['desc'] }}</p>
 </div>
 @endforeach
 </div>
 </div>
</section>

<!-- CARTE INTÉGRÉE -->
<section class="py-20 bg-[#17201D] relative overflow-hidden">
 <img src="{{ url('images/dokun_carte.jpg') }}" class="absolute inset-0 w-full h-full object-cover opacity-10" alt="" loading="lazy">
 <div class="absolute inset-0 wax-pattern opacity-30"></div>
 <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
 <div class="text-center mb-10 fade-up">
 <h2 class="serif text-3xl md:text-4xl text-white mb-3">{{ __('app.home_map_title') }}</h2>
 <p class="text-white/60 text-base max-w-xl mx-auto">{{ __('app.home_map_desc') }}</p>
 </div>
 <div class="bg-white rounded-2xl shadow-2xl overflow-hidden" style="height: 420px;">
 <div id="home-map" style="height: 100%; width: 100%;"></div>
 </div>
 <div class="text-center mt-6">
 <a href="{{ route('carte') }}" class="inline-flex items-center gap-2 px-7 py-3 bg-[#C99424] text-white font-bold rounded-full hover:bg-[#b3831f] transition shadow-lg text-sm">
 <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
 {{ __('app.home_cta_map') }}
 </a>
 </div>
 </div>
</section>

<!-- REJOINDRE L'ÉCOSYSTÈME (CDC §3 — Les acteurs de la plateforme) -->
<section class="py-28 bg-[#F8F6F0] relative overflow-hidden">
 <div class="absolute inset-0 wax-pattern opacity-20"></div>
 <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
 <div class="text-center mb-16 fade-up">
 <span class="inline-flex items-center gap-2 mb-4 px-5 py-2 rounded-full border border-[#C99424]/50 bg-[#C99424]/10 text-[#C99424] text-xs font-bold uppercase tracking-[0.2em]">
 <x-icon name="users" class="w-4 h-4" /> Rejoindre l'écosystème
 </span>
 <h2 class="serif text-4xl md:text-5xl text-[#064E3B] mb-4">Vous êtes…</h2>
 <p class="text-[#17201D]/60 max-w-2xl mx-auto text-lg">ƉƆKUN est un écosystème vivant. Chaque acteur a un rôle unique dans la chaîne de valeur du patrimoine culturel béninois.</p>
 <div class="h-1 w-20 bg-[#C99424] mx-auto mt-5"></div>
 </div>
 <div class="grid grid-cols-1 md:grid-cols-3 gap-8">

 {{-- VISITEUR / TOURISTE --}}
 <div class="bg-white rounded-[2rem] p-8 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all group">
 <div class="w-14 h-14 rounded-2xl bg-[#064E3B] flex items-center justify-center mb-6 group-hover:scale-110 transition-transform">
 <x-icon name="compass" class="w-7 h-7 text-[#C99424]" />
 </div>
 <span class="text-xs font-bold uppercase tracking-[0.2em] text-[#C99424] mb-2 block">Visiteur & Touriste</span>
 <h3 class="serif text-2xl text-[#064E3B] mb-4">Explorez, apprenez, vivez</h3>
 <ul class="space-y-2 text-[#17201D]/70 text-sm mb-8">
 <li class="flex items-start gap-2"><x-icon name="check-circle" class="w-4 h-4 text-[#064E3B] mt-0.5 shrink-0" /> Découvrez les artisans sur la carte interactive</li>
 <li class="flex items-start gap-2"><x-icon name="check-circle" class="w-4 h-4 text-[#064E3B] mt-0.5 shrink-0" /> Réservez des expériences culturelles uniques</li>
 <li class="flex items-start gap-2"><x-icon name="check-circle" class="w-4 h-4 text-[#064E3B] mt-0.5 shrink-0" /> Apprenez le Fon/Gun avec ƉƆKUN Learn</li>
 <li class="flex items-start gap-2"><x-icon name="check-circle" class="w-4 h-4 text-[#064E3B] mt-0.5 shrink-0" /> Gagnez des badges sur votre Passeport Culturel</li>
 </ul>
 <a href="{{ route('artisans.index') }}" class="inline-flex items-center gap-2 px-6 py-3 bg-[#064E3B] text-white font-bold rounded-xl hover:bg-[#064E3B]/90 transition text-sm">
 Explorer les artisans <x-icon name="bolt" class="w-4 h-4" />
 </a>
 </div>

 {{-- ARTISAN / ACTEUR CULTUREL --}}
 <div class="bg-[#064E3B] rounded-[2rem] p-8 shadow-2xl border border-[#C99424]/30 hover:shadow-xl hover:-translate-y-1 transition-all group relative overflow-hidden">
 <div class="absolute top-0 right-0 w-40 h-40 bg-[#C99424]/10 rounded-bl-full pointer-events-none"></div>
 <div class="w-14 h-14 rounded-2xl bg-[#C99424] flex items-center justify-center mb-6 group-hover:scale-110 transition-transform relative z-10">
 <x-icon name="flame" class="w-7 h-7 text-white" />
 </div>
 <span class="text-xs font-bold uppercase tracking-[0.2em] text-[#C99424] mb-2 block relative z-10">Artisan & Acteur Culturel</span>
 <h3 class="serif text-2xl text-white mb-4 relative z-10">Valorisez votre savoir-faire</h3>
 <ul class="space-y-2 text-white/70 text-sm mb-8 relative z-10">
 <li class="flex items-start gap-2"><x-icon name="check-circle" class="w-4 h-4 text-[#C99424] mt-0.5 shrink-0" /> Créez votre profil et fiche savoir-faire</li>
 <li class="flex items-start gap-2"><x-icon name="check-circle" class="w-4 h-4 text-[#C99424] mt-0.5 shrink-0" /> Recevez des réservations et gérez vos expériences</li>
 <li class="flex items-start gap-2"><x-icon name="check-circle" class="w-4 h-4 text-[#C99424] mt-0.5 shrink-0" /> Préservez votre histoire avec ƉƆKUN Voice</li>
 <li class="flex items-start gap-2"><x-icon name="check-circle" class="w-4 h-4 text-[#C99424] mt-0.5 shrink-0" /> Commission de 10% sur ventes & expériences</li>
 </ul>
 <a href="{{ route('actor-requests.form') }}" class="inline-flex items-center gap-2 px-6 py-3 bg-[#C99424] text-white font-bold rounded-xl hover:bg-yellow-500 transition text-sm relative z-10">
 {{ __('app.nav_join') }} <x-icon name="bolt" class="w-4 h-4" />
 </a>
 </div>

 {{-- PARTENAIRE HÔTEL / GUIDE / AGENCE --}}
 <div class="bg-white rounded-[2rem] p-8 shadow-lg border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all group">
 <div class="w-14 h-14 rounded-2xl bg-[#17201D] flex items-center justify-center mb-6 group-hover:scale-110 transition-transform">
 <x-icon name="gem" class="w-7 h-7 text-[#C99424]" />
 </div>
 <span class="text-xs font-bold uppercase tracking-[0.2em] text-[#C99424] mb-2 block">Hôtel, Guide & Agence</span>
 <h3 class="serif text-2xl text-[#064E3B] mb-4">Enrichissez votre offre</h3>
 <ul class="space-y-2 text-[#17201D]/70 text-sm mb-8">
 <li class="flex items-start gap-2"><x-icon name="check-circle" class="w-4 h-4 text-[#064E3B] mt-0.5 shrink-0" /> Intégrez des expériences culturelles à votre catalogue</li>
 <li class="flex items-start gap-2"><x-icon name="check-circle" class="w-4 h-4 text-[#064E3B] mt-0.5 shrink-0" /> Orientez vos clients vers les artisans locaux</li>
 <li class="flex items-start gap-2"><x-icon name="check-circle" class="w-4 h-4 text-[#064E3B] mt-0.5 shrink-0" /> Tableau de bord partenaire & suivi des commissions (V2)</li>
 <li class="flex items-start gap-2"><x-icon name="check-circle" class="w-4 h-4 text-[#064E3B] mt-0.5 shrink-0" /> Commission de 5% sur les orientations marketplace</li>
 </ul>
 <a href="{{ route('contact') }}" class="inline-flex items-center gap-2 px-6 py-3 bg-[#17201D] text-white font-bold rounded-xl hover:bg-[#17201D]/80 transition text-sm">
 Nous contacter <x-icon name="message" class="w-4 h-4" />
 </a>
 </div>

 </div>
 </div>
</section>

<!-- PARTENAIRES : split layout — texte à gauche, grille sobre à droite -->
<section class="py-24 bg-[#F8F6F0] relative overflow-hidden">
 <div class="absolute inset-0 wax-pattern opacity-20"></div>
 <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
 <div class="grid lg:grid-cols-[1fr_1.35fr] gap-12 lg:gap-16 items-center">
 <div class="fade-up">
 <span class="text-[#C99424] text-xs font-bold uppercase tracking-[0.2em]">{{ __('app.welcome_partners_badge') }}</span>
 <h2 class="serif text-4xl md:text-5xl text-[#064E3B] mt-3 mb-4">{{ __('app.welcome_partners_title') }}</h2>
 <p class="text-[#17201D]/60 text-lg max-w-xl">{{ __('app.welcome_partners_sub') }}</p>
 <div class="h-1 w-20 bg-[#C99424] mt-6 mb-8"></div>
 <a href="{{ route('contact') }}" class="inline-flex items-center gap-2 px-7 py-3 bg-[#064E3B] text-white font-bold rounded-full hover:bg-[#064E3B]/90 hover:-translate-y-0.5 transition shadow-lg shadow-[#064E3B]/20">{{ __('app.welcome_partners_cta') }} →</a>
 </div>
 <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 fade-up">
 @foreach($partners as $partner)
 <a href="{{ $partner['url'] }}"
 @if(str_starts_with($partner['url'], 'http')) target="_blank" rel="noopener noreferrer" @endif
 aria-label="{{ $partner['name'] }}"
 class="group block bg-white rounded-2xl border border-gray-100 p-5 text-center hover:shadow-xl hover:-translate-y-1 hover:border-[#C99424]/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#064E3B] transition-all duration-300">
 <div class="h-20 flex items-center justify-center">
 @if(!empty($partner['logo']))
 <img src="{{ $partner['logo'] }}" alt="{{ $partner['name'] }}" loading="lazy" class="max-h-12 w-auto max-w-[85%] object-contain grayscale opacity-70 group-hover:grayscale-0 group-hover:opacity-100 group-hover:scale-105 transition-all duration-300">
 @else
 <div class="w-14 h-14 rounded-xl bg-slate-100 text-[#17201D]/60 serif text-xl font-bold flex items-center justify-center group-hover:bg-[#064E3B] group-hover:text-[#C99424] group-hover:scale-105 transition-all duration-300" aria-hidden="true">{{ $partner['initials'] }}</div>
 @endif
 </div>
 <h3 class="font-bold text-sm text-[#17201D] group-hover:text-[#064E3B] transition-colors">{{ $partner['name'] }}</h3>
 <p class="text-[#17201D]/55 text-xs mt-2 leading-relaxed transition-all duration-300 md:opacity-0 md:max-h-0 md:overflow-hidden md:group-hover:opacity-100 md:group-hover:max-h-24 md:group-focus-within:opacity-100 md:group-focus-within:max-h-24">{{ $partner['desc'] }}</p>
 </a>
 @endforeach
 </div>
 </div>
 </div>
</section>

@if($testimonials->isNotEmpty())
<!-- TÉMOIGNAGES -->
<section class="py-24 bg-white">
 <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
 <div class="text-center mb-14 fade-up">
 <span class="text-[#C99424] text-xs font-bold uppercase tracking-[0.2em]">{{ __('app.welcome_testimonials_badge') }}</span>
 <h2 class="serif text-4xl md:text-5xl text-[#064E3B] mt-3 mb-3">{{ __('app.welcome_testimonials_title') }}</h2>
 <p class="text-[#17201D]/60 text-lg max-w-2xl mx-auto">{{ __('app.welcome_testimonials_sub') }}</p>
 <div class="h-1 w-20 bg-[#C99424] mx-auto mt-5"></div>
 </div>
 <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
 @foreach($testimonials as $review)
 @php
 $name = $review->user?->name ?? __('app.welcome_testimonial_visitor');
 $parts = preg_split('/\s+/', trim($name));
 $initials = strtoupper(substr($parts[0] ?? 'V', 0, 1) . substr($parts[1] ?? '', 0, 1));
 @endphp
 <article class="bg-[#F8F6F0] rounded-2xl p-7 border border-gray-100 hover:shadow-lg transition-shadow">
 <div class="flex items-center gap-4 mb-5">
 <div class="w-12 h-12 rounded-full bg-[#064E3B] text-[#C99424] font-bold flex items-center justify-center">{{ $initials }}</div>
 <div class="min-w-0">
 <p class="font-bold text-[#17201D] truncate">{{ $name }}</p>
 <p class="text-[#C99424] text-xs font-semibold uppercase tracking-wider truncate">{{ $review->artisan?->professional_name ?? __('app.welcome_testimonial_artisan') }}</p>
 </div>
 </div>
 <div class="flex gap-1 mb-3 text-[#C99424] text-lg" aria-label="{{ $review->rating }}/5">
 @for($i = 1; $i <= 5; $i++)<span class="{{ $i <= $review->rating ? '' : 'opacity-20' }}">★</span>@endfor
 </div>
 <p class="text-[#17201D]/70 text-sm leading-relaxed">“{{ \Illuminate\Support\Str::limit($review->comment, 180) }}”</p>
 </article>
 @endforeach
 </div>
 </div>
</section>
@endif

@if($news->isNotEmpty())
<!-- ACTUALITÉS -->
<section class="py-24 bg-[#F8F6F0] relative overflow-hidden">
 <div class="absolute inset-0 wax-pattern opacity-20"></div>
 <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
 <div class="flex flex-col md:flex-row justify-between items-end mb-12 gap-6 fade-up">
 <div>
 <span class="text-[#C99424] text-xs font-bold uppercase tracking-[0.2em]">{{ __('app.welcome_news_badge') }}</span>
 <h2 class="serif text-4xl md:text-5xl text-[#064E3B] mt-3 mb-3">{{ __('app.welcome_news_title') }}</h2>
 <p class="text-[#17201D]/60 text-lg max-w-xl">{{ __('app.welcome_news_sub') }}</p>
 <div class="h-1 w-20 bg-[#C99424] mt-5"></div>
 </div>
 </div>
 <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
 @foreach($news as $item)
 <a href="{{ $item->link }}" class="group bg-white rounded-2xl overflow-hidden border border-gray-100 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
 <div class="h-48 overflow-hidden relative">
 <img src="{{ $item->image_url }}" alt="{{ $item->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700" loading="lazy">
 @if($item->tag)
 <span class="absolute top-4 left-4 bg-[#C99424] text-white text-[10px] font-bold uppercase tracking-wider px-3 py-1.5 rounded-full">{{ $item->tag }}</span>
 @endif
 </div>
 <div class="p-6">
 <p class="text-[#17201D]/40 text-xs font-semibold uppercase tracking-wider mb-2">{{ $item->published_at?->translatedFormat('d F Y') }}</p>
 <h3 class="serif text-xl text-[#17201D] mb-3 group-hover:text-[#064E3B] transition-colors">{{ $item->title }}</h3>
 <p class="text-[#17201D]/60 text-sm leading-relaxed mb-4">{{ $item->excerpt }}</p>
 <span class="text-[#C99424] font-bold text-xs uppercase tracking-wider inline-flex items-center gap-1 group-hover:gap-3 transition-all">{{ __('app.welcome_news_read') }} →</span>
 </div>
 </a>
 @endforeach
 </div>
 </div>
</section>
@endif

<!-- REJOIGNEZ LA COMMUNAUTÉ : split éditorial — promesse à gauche, cartes réseaux à droite -->
<section class="py-24 bg-[#064E3B] text-white relative overflow-hidden">
 <div class="absolute inset-0 wax-pattern opacity-30"></div>
 <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
 <div class="grid lg:grid-cols-[1fr_1.25fr] gap-12 lg:gap-16 items-center">
 <div class="fade-up">
 <span class="text-[#C99424] text-xs font-bold uppercase tracking-[0.2em]">{{ __('app.welcome_social_badge') }}</span>
 <h2 class="serif text-4xl md:text-5xl mt-3 mb-4">{{ __('app.welcome_social_title') }}</h2>
 <p class="text-white/70 text-lg max-w-xl">{{ __('app.welcome_social_sub') }}</p>
 <div class="h-1 w-20 bg-[#C99424] mt-6"></div>
 </div>
 <div class="grid sm:grid-cols-2 gap-4 fade-up">
 @foreach($socials as $social)
 <a href="{{ $social['url'] }}"
 @if($social['external']) target="_blank" rel="noopener noreferrer" @endif
 aria-label="{{ __('app.welcome_social_'.$social['key']) }}"
 class="group flex items-center gap-4 bg-white/5 hover:bg-white/10 border border-white/10 hover:border-[#C99424]/50 rounded-2xl p-5 transition-all duration-300 hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#C99424]">
 <span class="flex-shrink-0 w-12 h-12 rounded-xl bg-white/10 border border-white/15 flex items-center justify-center text-white group-hover:bg-[#C99424] group-hover:text-[#17201D] group-hover:scale-105 transition-all duration-300">
 <x-icon :name="$social['icon']" class="w-6 h-6" />
 </span>
 <span class="min-w-0 flex-1">
 <span class="block font-bold">{{ __('app.welcome_social_'.$social['key']) }}</span>
 <span class="block text-sm text-white/60 mt-0.5">{{ __('app.welcome_social_'.$social['key'].'_desc') }}</span>
 </span>
 <span class="flex-shrink-0 text-white/40 group-hover:text-[#C99424] group-hover:translate-x-0.5 transition-all" aria-hidden="true">→</span>
 </a>
 @endforeach
 </div>
 </div>
 </div>
</section>

<!-- CTA FINAL -->
<section class="py-28 text-center relative overflow-hidden">
 <img src="{{ url('images/dokun_bg.jpeg') }}" class="absolute inset-0 w-full h-full object-cover" alt="" loading="lazy">
 <div class="absolute inset-0 bg-[#064E3B]/85"></div>
 <div class="absolute inset-0 wax-pattern opacity-40"></div>
 <div class="relative z-10 max-w-3xl mx-auto px-4 fade-up">
 <h2 class="serif text-4xl md:text-5xl text-white mb-6">{{ __('app.home_final_title') }}</h2>
 <p class="text-white/80 text-lg mb-10">{{ __('app.home_final_desc') }}</p>
 <div class="flex flex-col sm:flex-row justify-center gap-5">
 <a data-track="final-map" href="{{ route('carte') }}" class="px-8 py-4 bg-[#C99424] text-white font-bold rounded-full hover:bg-[#b3831f] shadow-xl transition-all text-lg">{{ __('app.home_final_map') }}</a>
 <a data-track="final-artisans" href="{{ route('artisans.index') }}" class="px-8 py-4 border-2 border-white text-white font-bold rounded-full hover:bg-white hover:text-[#064E3B] transition-all text-lg">{{ __('app.home_final_artisans') }}</a>
 </div>
 </div>
</section>

<!-- FOOTER -->
@include('partials.footer')

<!-- CARROUSELS & VIDÉO MULTILINGUE -->
<script>
 function scrollTrack(id, dir) {
  const el = document.getElementById(id);
  if (el) el.scrollBy({ left: dir * Math.min(el.clientWidth * 0.8, 520), behavior: 'smooth' });
 }
 function switchVideo(lang, btn) {
  const video = document.getElementById('explication-video');
  if (video) {
   const source = video.querySelector('source');
   if (source) {
    source.src = '{{ url('videos') }}/explication-' + lang + '.mp4';
    video.load();
    video.play().catch(() => {});
   }
  }
  document.querySelectorAll('.video-lang-btn').forEach(b => b.classList.remove('is-active'));
  if (btn) btn.classList.add('is-active');
 }
</script>

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css">
<script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>
<script>
(function () {
 let mapInitialized = false;
 function initHomeMap() {
 if (mapInitialized) return;
 mapInitialized = true;
 const homeMap = L.map('home-map', { zoomControl: true, scrollWheelZoom: false }).setView([6.4969, 2.6289], 13);
 L.control.zoom({ position: 'topleft' }).addTo(homeMap);

 // OSM standard tiles (gris clair ville, vert végétation, bleu lagune, routes orange/jaune)
 L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
 attribution: '&copy; OpenStreetMap',
 maxZoom: 19
 }).addTo(homeMap);

 // Marqueurs goutte bleu roi
 const dropIcon = L.divIcon({
 className: 'drop-marker',
 html: `<svg viewBox="0 0 28 36" xmlns="http://www.w3.org/2000/svg">
 <path d="M14 0C6.3 0 0 6.3 0 14c0 10.5 14 22 14 22s14-11.5 14-22C28 6.3 21.7 0 14 0z" fill="#2563EB"/>
 <circle cx="14" cy="13.5" r="5.5" fill="#ffffff"/>
 </svg><div class="drop-shadow"></div>`,
 iconSize: [28, 36],
 iconAnchor: [14, 34],
 popupAnchor: [0, -30]
 });

 const artisans = @json($mapArtisans ?? []);

 // Un marqueur = un artisan (les quartiers servent uniquement au cadrage),
 // regroupés en clusters quand ils se chevauchent.
 const markersLayer = window.L.markerClusterGroup
 ? L.markerClusterGroup({ showCoverageOnHover: false, maxClusterRadius: 50 })
 : L.featureGroup();
 artisans.forEach(a => {
 if (!a.latitude || !a.longitude) return;
 L.marker([a.latitude, a.longitude], { icon: dropIcon }).addTo(markersLayer)
 .bindPopup(`<strong style="font-family:'Manrope'">${a.professional_name || (a.first_name + ' ' + a.last_name)}</strong><br><a href="/artisans/${a.id}" style="color:#2563EB;font-size:12px;">{{ __('app.map_view_profile') }}</a>`);
 });
 markersLayer.addTo(homeMap);
 }
 const mapTarget = document.getElementById('home-map');
 if (mapTarget && 'IntersectionObserver' in window) {
 const mapObserver = new IntersectionObserver(entries => {
 entries.forEach(entry => { if (entry.isIntersecting) { initHomeMap(); mapObserver.disconnect(); } });
 }, { rootMargin: '400px' });
 mapObserver.observe(mapTarget);
 } else {
 initHomeMap();
 }
})();
</script>

<script>
 // Suivi first-party des CTA de la welcome (alimente le Pilotage admin).
 (function () {
 const token = document.querySelector('meta[name="csrf-token"]')?.content;
 document.querySelectorAll('[data-track]').forEach(function (el) {
 el.addEventListener('click', function () {
 if (!token) return;
 const body = new URLSearchParams({ target: el.dataset.track });
 fetch('{{ url('/welcome-click') }}', {
 method: 'POST',
 headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
 body: body,
 keepalive: true
 }).catch(function () {});
 });
 });
 })();
</script>

</body>
</html>
