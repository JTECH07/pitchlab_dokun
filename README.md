# ƉƆKUN — Patrimoine vivant du Bénin - Porto-Novo

ƉƆKUN est une plateforme de découverte et de réservation d’expériences autour des savoir-faire traditionnels de Porto-Novo.

## Parcours disponibles

- Visiteurs, touristes, guides et partenaires : exploration des savoir-faire, carte, répertoire des artisans, catalogue d’expériences et suivi des réservations.
- Détenteurs de savoir-faire : espace « Mon atelier » pour traiter leurs propres demandes de réservation.
- Administrateurs : gestion des artisans, catégories, savoir-faire et réservations. Les routes `/admin` sont protégées par rôle.

Les réservations d’expériences passent par FedaPay (Mobile Money). Le paiement est vérifié côté serveur, la réservation est créée après approbation, puis l’artisan reçoit un email avec un billet QR. Une transaction réelle nécessite les clés FedaPay et un webhook correctement configuré.

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configurez ensuite la base de données dans `.env`, puis lancez :

```bash
php artisan migrate --seed
php artisan serve
```

## Tests

```bash
php artisan test
```

## Front-end

Les pages utilisent Tailwind via CDN pour rester légères et fonctionner immédiatement. Si vous souhaitez compiler les assets Vite du projet :

```bash
npm install --ignore-scripts
npm run build
```

## Files d'attente (queues)

Les emails (vérification, mots de passe temporaires, notifications artisan/acteur, formulaire de contact) sont **asynchrones** et passent par la file `database`. En production, un worker doit tourner en permanence, sinon **aucun email ne part** :

```bash
php artisan queue:work
```

Il est recommandé de configurer [Supervisor](https://supervisord.org/) (ou systemd) pour maintenir ce process actif :

```ini
[program:php-queue-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /chemin/vers/dokun/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
numprocs=2
```

> **Attention** : les emails restent bloqués dans la table `jobs` tant qu'un worker n'est pas lancé.

## Variables d'environnement clés (.env)

| Variable | Rôle |
|----------|------|
| `APP_KEY` | Clé de chiffrement Laravel, à générer une fois et à conserver |
| `APP_URL` | URL publique (ex. `https://dokun.onrender.com`) |
| `APP_LOCALE=fr` | Langue par défaut de l'interface |
| `QUEUE_CONNECTION=database` | File d'attente des emails et notifications |
| `MAIL_MAILER=smtp` | En production, remplacer `log` par SMTP (Brevo) |
| `MAIL_SCHEME` | `null` pour STARTTLS (port 587) ou `smtps` (port 465) |
| `MAIL_FROM_ADDRESS` | Expéditeur vérifié chez Brevo |
| `MEDIA_DISK` | `public` en local, `s3` pour S3/R2/B2 en production |
| `AWS_*` | Identifiants et configuration du stockage S3/R2/B2 |
| `PAYMENT_GATEWAY` | Passerelle active : `fedapay` (défaut) ou `kkiapay` |
| `FEDAPAY_SECRET_KEY` | Clé secrète FedaPay |
| `FEDAPAY_WEBHOOK_SECRET` | Secret de l'endpoint webhook (Workbench → Webhooks) |
| `FEDAPAY_ENV` | `sandbox` ou `live` |
| `KKIAPAY_PUBLIC_KEY` | Clé publique KKiaPay (widget) |
| `KKIAPAY_PRIVATE_KEY` | Clé privée KKiaPay (vérification serveur) |
| `KKIAPAY_SECRET_KEY` | Clé secrète KKiaPay (vérification serveur) |
| `KKIAPAY_WEBHOOK_SECRET` | Hash secret du webhook KKiaPay (dashboard) |
| `KKIAPAY_ENV` | `sandbox` ou `live` |
| `GEMINI_API_KEY` | Bridge, Voice (transcription audio), assistant IA et traduction (fallback si vide) |
| `GEMINI_MODEL` | Modèle Gemini utilisé (ex. `gemini-2.5-flash` si le modèle par défaut n'existe plus) |
| `WHATSAPP_API_TOKEN` | Notifications WhatsApp Cloud API (optionnel) |
| `DOKUN_COMMISSION_*` | Taux de commission réservation/marketplace/partenaire |

### Production : stockage et emails

Sur Render, `MEDIA_DISK=public` est **éphémère** : les photos, archives vocales et moments sont perdus à chaque redéploiement. Configurer un bucket S3/R2/B2 et passer `MEDIA_DISK=s3`.

Le webhook FedaPay doit être déclaré sur `https://<domaine>/api/fedapay/webhook` et son secret doit être renseigné dans `FEDAPAY_WEBHOOK_SECRET`. Sans ce secret, le webhook est rejeté en production.

### Paiement KKiaPay

Pour activer KKiaPay, définir `PAYMENT_GATEWAY=kkiapay` et renseigner `KKIAPAY_PUBLIC_KEY`, `KKIAPAY_PRIVATE_KEY`, `KKIAPAY_SECRET_KEY`, `KKIAPAY_WEBHOOK_SECRET` et `KKIAPAY_ENV` (`sandbox` ou `live`).

- Le paiement se fait via le widget KKiaPay sur une page de checkout hébergée par ƉƆKUN (`/paiement/kkiapay/{reference}`), compatible réservations et marketplace.
- Le callback (`/paiement/kkiapay/callback`) et le webhook (`/api/kkiapay/webhook`) vérifient systématiquement la transaction côté serveur via `POST /api/v1/transactions/status` avec les trois clés API et contrôlent le montant attendu.
- Le webhook doit être déclaré sur `https://<domaine>/api/kkiapay/webhook` avec le hash secret fourni dans le dashboard KKiaPay ; l'en-tête `x-kkiapay-secret` est comparé en temps constant.
- Les règlements sont idempotents : un rejeu du callback ou du webhook ne duplique ni réservation, ni commande, ni reversement.

### Marketplace ƉƆKUN

Le marché public est disponible sur `/marche`. Les artisans gèrent leur boutique depuis `/mon-atelier/boutique` et leurs commandes depuis `/mon-atelier/commandes`. L'administration suit les produits, commandes et reversements dans `/admin/products`, `/admin/orders` et `/admin/payouts`.

- Commission marketplace : `DOKUN_COMMISSION_MARKETPLACE` (5 % par défaut), calculée par ligne et figée dans la commande.
- Un reversement artisan est créé au paiement confirmé (callback ou webhook), jamais dupliqué.
- Les produits démo sont créés par `DatabaseSeeder` ; les images de boutique sont stockées via `MEDIA_DISK` (`products/`).

### Espace partenaire & événements

Les comptes `guide`, `partner`, `institution` et `researcher` disposent d'un tableau de bord partenaire sur `/partenaire` (redirection automatique depuis `/dashboard`) : visites parrainées, clients orientés, réservations payées, commissions et taux de conversion.

- Lien de parrainage : `?ref=CODE` sur les pages publiques ; la visite est enregistrée une fois par session puis rattachée à la réservation au paiement (`partner_id`, `referral_code`, `partner_commission`).
- Taux de commission partenaire : `DOKUN_COMMISSION_PARTNER` (5 % par défaut).
- Événements : gestion par les partenaires sur `/partenaire/evenements`, modération admin sur `/admin/events`, pages publiques `/evenements` et inscription en ligne avec contrôle de capacité.

### Assistant culturel IA (ƉƆKUN AI)

L'assistant est disponible sur `/assistant` (membres connectés). Le flux est : Utilisateur → Laravel → `DokunAssistantService` → Gemini (`function calling`) → Laravel → Utilisateur. La clé `GEMINI_API_KEY` reste exclusivement côté serveur.

- Outils métier appelés par le modèle : `searchExperiences`, `searchKnowledge`, `recommendExperience`, `checkAvailability`, `createReservation`.
- Les réponses factuelles (prix, artisans, événements, glossaire) proviennent uniquement de la base ; en l'absence de source vérifiée, l'assistant répond « Je ne dispose pas d'une information vérifiée sur ce point. »
- `createReservation` ne crée qu'un brouillon en cache (20 min) ; la réservation n'est enregistrée qu'après clic de confirmation (endpoint `features.assistant.confirm-booking`).
- Conversations persistées dans `ai_conversations`.

### ƉƆKUN Voice

Les archives vocales des artisans (fichiers audio ≤ 15 Mo) sont transcrites par Gemini à partir du contenu audio réel, puis traduites en français et en anglais. En cas d'échec de transcription, l'archive est conservée et pourra être transcrite manuellement depuis l'administration.

### Production : base de données Render

La base PostgreSQL gratuite Render expire après 30 jours. Pour un lancement réel, prévoir une base payante ou un PostgreSQL managé avec sauvegardes.
