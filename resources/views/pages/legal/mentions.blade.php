<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mentions légales · ƉƆKUN</title>
    <link href="https://fonts.bunny.net/css?family=dm-serif-display:400|manrope:400,600,700,800&display=swap" rel="stylesheet"/>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config={darkMode:'class',theme:{extend:{colors:{dokun:{green:'#064E3B',gold:'#C99424',ivory:'#F8F6F0',charcoal:'#17201D'}},fontFamily:{sans:['Manrope','sans-serif'],serif:['"DM Serif Display"','serif']}}}}</script>
    <style>
        body { font-family: 'Manrope', sans-serif; }
        h1, h2, h3, .serif { font-family: 'DM Serif Display', serif; }
        .wax-pattern{background-image:url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' stroke='%23C99424' stroke-opacity='0.25'%3E%3Ccircle cx='30' cy='30' r='12'/%3E%3Ccircle cx='0' cy='0' r='8'/%3E%3Ccircle cx='60' cy='0' r='8'/%3E%3Ccircle cx='0' cy='60' r='8'/%3E%3Ccircle cx='60' cy='60' r='8'/%3E%3Cpath d='M30 18l10 12-10 12-10-12z'/%3E%3C/g%3E%3C/svg%3E");}
    </style>
</head>
<body class="antialiased bg-dokun-ivory text-dokun-charcoal dark:bg-[#17201D] dark:text-[#e2e8e0]">
@include('partials.navbar', ['active' => ''])

<main class="relative overflow-hidden">
    <div class="absolute inset-0 wax-pattern opacity-30"></div>
    <div class="relative z-10 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-28 md:pt-36 pb-20">
        <a href="{{ route('home') }}" class="text-xs font-bold uppercase tracking-wider text-[#C99424] hover:underline">← Retour à l'accueil</a>
        <h1 class="serif text-4xl md:text-5xl text-[#064E3B] mt-4 mb-3">Mentions légales</h1>
        <p class="text-[#17201D]/50 text-sm mb-10">Dernière mise à jour : décembre 2026</p>

        <div class="space-y-8 text-[#17201D]/75 leading-relaxed">
            <section>
                <h2 class="serif text-2xl text-[#064E3B] mb-3">1. Éditeur du site</h2>
                <p>Le site <strong>ƉƆKUN</strong> est édité dans le cadre du projet PitchLab, une initiative de valorisation du patrimoine culturel et artisanal de Porto-Novo, au Bénin. Le responsable de la publication est l'équipe PitchLab.</p>
                <p class="mt-3">Contact : <a href="mailto:contact@dokun.bj" class="text-[#C99424] font-semibold hover:underline">contact@dokun.bj</a></p>
            </section>

            <section>
                <h2 class="serif text-2xl text-[#064E3B] mb-3">2. Hébergement</h2>
                <p>Le site est hébergé par <strong>Render Services, Inc.</strong> (États-Unis). Les données applicatives sont stockées sur l'infrastructure Render et, le cas échéant, sur un service de stockage objet compatible S3 (Amazon S3, Cloudflare R2 ou Backblaze B2).</p>
            </section>

            <section>
                <h2 class="serif text-2xl text-[#064E3B] mb-3">3. Propriété intellectuelle</h2>
                <p>L'ensemble des contenus présents sur ƉƆKUN (textes, photographies, vidéos, enregistrements sonores, illustrations, logos et éléments graphiques) est protégé par le droit d'auteur. Sauf mention contraire, ces contenus appartiennent à leurs auteurs respectifs ou à PitchLab.</p>
                <p class="mt-3">Toute reproduction, représentation, modification ou diffusion, totale ou partielle, sans autorisation écrite préalable est interdite. Les récits et savoir-faire traditionnels partagés par les artisans restent la propriété morale de leurs communautés.</p>
            </section>

            <section>
                <h2 class="serif text-2xl text-[#064E3B] mb-3">4. Responsabilité</h2>
                <p>ƉƆKUN met tout en œuvre pour fournir des informations exactes et à jour. Toutefois, la plateforme ne peut garantir l'exhaustivité ou l'actualité permanente des contenus. Les informations relatives aux artisans, aux expériences et aux réservations sont fournies à titre indicatif et peuvent évoluer.</p>
                <p class="mt-3">ƉƆKUN ne saurait être tenu responsable des dommages directs ou indirects résultant de l'utilisation du site ou de l'impossibilité d'y accéder.</p>
            </section>

            <section>
                <h2 class="serif text-2xl text-[#064E3B] mb-3">5. Liens externes</h2>
                <p>Le site peut contenir des liens vers des sites tiers (partenaires, réseaux sociaux, services de paiement). ƉƆKUN n'exerce aucun contrôle sur ces sites et décline toute responsabilité quant à leur contenu ou à leurs pratiques.</p>
            </section>

            <section>
                <h2 class="serif text-2xl text-[#064E3B] mb-3">6. Contact</h2>
                <p>Pour toute question relative aux présentes mentions légales, écrivez-nous à <a href="mailto:contact@dokun.bj" class="text-[#C99424] font-semibold hover:underline">contact@dokun.bj</a> ou via la <a href="{{ route('contact') }}" class="text-[#C99424] font-semibold hover:underline">page de contact</a>.</p>
            </section>
        </div>
    </div>
</main>

@include('partials.footer')
</body>
</html>
