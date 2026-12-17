<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Politique de confidentialité · ƉƆKUN</title>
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
        <h1 class="serif text-4xl md:text-5xl text-[#064E3B] mt-4 mb-3">Politique de confidentialité</h1>
        <p class="text-[#17201D]/50 text-sm mb-10">Dernière mise à jour : décembre 2026</p>

        <div class="space-y-8 text-[#17201D]/75 leading-relaxed">
            <section>
                <h2 class="serif text-2xl text-[#064E3B] mb-3">1. Données que nous collectons</h2>
                <ul class="list-disc pl-6 space-y-2">
                    <li><strong>Données de compte :</strong> nom, adresse e-mail, mot de passe (chiffré), préférences de langue.</li>
                    <li><strong>Données de réservation :</strong> nom, e-mail, téléphone, dates, expériences choisies et messages adressés aux artisans.</li>
                    <li><strong>Contenus partagés :</strong> avis, photos, vidéos, récits et fichiers audio déposés sur la plateforme.</li>
                    <li><strong>Données techniques :</strong> adresse IP, type de navigateur, pages consultées et journaux de connexion nécessaires à la sécurité.</li>
                </ul>
            </section>

            <section>
                <h2 class="serif text-2xl text-[#064E3B] mb-3">2. Finalités du traitement</h2>
                <p>Vos données sont utilisées pour :</p>
                <ul class="list-disc pl-6 space-y-2 mt-2">
                    <li>créer et gérer votre compte ;</li>
                    <li>traiter les demandes de réservation et mettre en relation visiteurs et artisans ;</li>
                    <li>publier les avis et contenus que vous choisissez de partager ;</li>
                    <li>envoyer des notifications liées à vos réservations et, si vous y consentez, des informations sur la plateforme ;</li>
                    <li>assurer la sécurité, la modération et l'amélioration du service.</li>
                </ul>
            </section>

            <section>
                <h2 class="serif text-2xl text-[#064E3B] mb-3">3. Base légale</h2>
                <p>Les traitements reposent sur l'exécution du contrat (gestion du compte et des réservations), votre consentement (communications facultatives, publication de contenus), l'intérêt légitime (sécurité et amélioration du service) et le respect d'obligations légales.</p>
            </section>

            <section>
                <h2 class="serif text-2xl text-[#064E3B] mb-3">4. Durée de conservation</h2>
                <p>Les données de compte sont conservées tant que votre compte est actif, puis supprimées ou anonymisées après une période raisonnable. Les données de réservation et de facturation sont conservées pendant la durée nécessaire au suivi comptable et aux obligations légales. Les contenus publiés peuvent être conservés jusqu'à leur retrait ou la suppression du compte.</p>
            </section>

            <section>
                <h2 class="serif text-2xl text-[#064E3B] mb-3">5. Partage des données</h2>
                <p>Nous ne vendons pas vos données. Elles peuvent être transmises à des prestataires techniques strictement nécessaires au service :</p>
                <ul class="list-disc pl-6 space-y-2 mt-2">
                    <li><strong>KKiaPay</strong> et <strong>FedaPay</strong> pour le traitement des paiements en ligne ;</li>
                    <li><strong>Brevo</strong> pour l'envoi des e-mails transactionnels ;</li>
                    <li><strong>Render</strong> et notre prestataire de stockage objet pour l'hébergement ;</li>
                    <li><strong>WhatsApp</strong> lorsque vous choisissez de contacter un artisan par ce canal ;</li>
                    <li>les autorités compétentes, si la loi l'exige.</li>
                </ul>
            </section>

            <section>
                <h2 class="serif text-2xl text-[#064E3B] mb-3">6. Vos droits</h2>
                <p>Conformément à la réglementation applicable, vous disposez d'un droit d'accès, de rectification, d'effacement, de limitation, d'opposition et de portabilité de vos données. Vous pouvez exercer ces droits en écrivant à <a href="mailto:contact@dokun.bj" class="text-[#C99424] font-semibold hover:underline">contact@dokun.bj</a>.</p>
                <p class="mt-3">Vous pouvez également retirer votre consentement à tout moment lorsque le traitement repose sur celui-ci.</p>
            </section>

            <section>
                <h2 class="serif text-2xl text-[#064E3B] mb-3">7. Cookies et traceurs</h2>
                <p>Le site utilise des cookies strictement nécessaires à son fonctionnement (session, sécurité, préférences). Aucun cookie publicitaire n'est déposé sans votre consentement. Vous pouvez configurer votre navigateur pour refuser les cookies, au risque de limiter certaines fonctionnalités.</p>
            </section>

            <section>
                <h2 class="serif text-2xl text-[#064E3B] mb-3">8. Sécurité</h2>
                <p>Nous mettons en œuvre des mesures techniques et organisationnelles appropriées pour protéger vos données contre l'accès non autorisé, la perte ou l'altération : chiffrement des mots de passe, connexions sécurisées, contrôle des accès et sauvegardes régulières.</p>
            </section>

            <section>
                <h2 class="serif text-2xl text-[#064E3B] mb-3">9. Contact</h2>
                <p>Pour toute question relative à cette politique ou à vos données personnelles, contactez-nous à <a href="mailto:contact@dokun.bj" class="text-[#C99424] font-semibold hover:underline">contact@dokun.bj</a> ou via la <a href="{{ route('contact') }}" class="text-[#C99424] font-semibold hover:underline">page de contact</a>.</p>
            </section>
        </div>
    </div>
</main>

@include('partials.footer')
</body>
</html>
