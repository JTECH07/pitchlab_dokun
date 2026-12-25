<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Modèle économique ƉƆKUN
    |--------------------------------------------------------------------------
    |
    | Commission prélevée par la plateforme sur les réservations d'expériences
    | et sur les ventes marketplace. Ces taux sont configurables depuis
    | l'administration / variables d'environnement.
    |
    | Modèle : freemium + abonnements + commissions (10% réservation,
    | 5% marketplace).
    |
    */

    // Commission sur les réservations d'expériences (fraction décimale).
    'commission_reservation_rate' => (float) env('DOKUN_COMMISSION_RESERVATION', 0.10),

    // Commission sur les ventes marketplace (fraction décimale).
    'commission_marketplace_rate' => (float) env('DOKUN_COMMISSION_MARKETPLACE', 0.05),

    // Commission reversée aux partenaires (guides, hôtels, agences) sur les
    // réservations générées via leur code de parrainage.
    'commission_partner_rate' => (float) env('DOKUN_COMMISSION_PARTNER', 0.05),

    // Frais de service minimum sur une réservation (XOF).
    'min_service_fee' => (int) env('DOKUN_MIN_SERVICE_FEE', 500),

    // Recherche sémantique (RAG) : provider d'embeddings intercambiable.
    // "gemini" (défaut, clé GEMINI_API_KEY existante) ou "local" (endpoint
    // compatible OpenAI, ex. multilingual-e5 servi en interne — souveraineté).
    'ai_search' => [
        'enabled' => (bool) env('DOKUN_AI_SEARCH_ENABLED', true),
        'provider' => env('DOKUN_EMBEDDING_PROVIDER', 'gemini'),
        'gemini_embedding_model' => env('GEMINI_EMBEDDING_MODEL', 'gemini-embedding-001'),
        'local_embedding_url' => env('DOKUN_LOCAL_EMBEDDING_URL', ''),
        'local_embedding_model' => env('DOKUN_LOCAL_EMBEDDING_MODEL', 'multilingual-e5-base'),
        'local_embedding_api_key' => env('DOKUN_LOCAL_EMBEDDING_API_KEY', ''),
        'min_score' => (float) env('DOKUN_EMBEDDING_MIN_SCORE', 0.35),
    ],

    // Disque de stockage des médias téléversés : "public" (local) ou "s3"
    // (Amazon S3, Cloudflare R2, Backblaze B2, ...).
    'media_disk' => env('MEDIA_DISK', 'public'),

    // Passerelle de paiement active : fedapay ou kkiapay.
    'payment_gateway' => env('PAYMENT_GATEWAY', 'fedapay'),

    // Comptes de démonstration / administration.
    'seed_demo_data' => (bool) env('SEED_DEMO_DATA', true),
    'demo_password' => env('DEMO_PASSWORD'),
    'admin_email' => env('ADMIN_EMAIL'),
    'admin_password' => env('ADMIN_PASSWORD'),
    'admin_name' => env('ADMIN_NAME', 'Admin ƉƆKUN'),

    // Adresse de contact affichée sur le site.
    'contact_email' => env('CONTACT_EMAIL', 'contact@dokun.bj'),

    // Comptes sociaux officiels (vides = carte non affichée).
    'social_links' => [
        'facebook' => env('SOCIAL_FACEBOOK_URL', ''),
        'instagram' => env('SOCIAL_INSTAGRAM_URL', ''),
        'tiktok' => env('SOCIAL_TIKTOK_URL', ''),
        'youtube' => env('SOCIAL_YOUTUBE_URL', ''),
        'whatsapp' => env('SOCIAL_WHATSAPP_URL', ''),
    ],
];
