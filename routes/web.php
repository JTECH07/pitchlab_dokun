<?php

use App\Http\Controllers\Admin\ArtisanAdminController;
use App\Http\Controllers\Admin\CategoryAdminController;
use App\Http\Controllers\Admin\ExperienceAdminController;
use App\Http\Controllers\Admin\MediaAdminController;
use App\Http\Controllers\Admin\UserAdminController;
use App\Http\Controllers\Admin\ReservationAdminController;
use App\Http\Controllers\Admin\SavoirFaireAdminController;
use App\Http\Controllers\Admin\QuartierAdminController;
use App\Http\Controllers\Admin\ProductAdminController;
use App\Http\Controllers\Admin\OrderAdminController;
use App\Http\Controllers\Admin\PayoutAdminController;
use App\Http\Controllers\Admin\EventAdminController;
use App\Http\Controllers\Admin\StoryAdminController;
use App\Http\Controllers\Admin\CulturalRouteAdminController;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\CulturalRouteController;
use App\Http\Controllers\ArtisanProductController;
use App\Http\Controllers\ArtisanPublicController;
use App\Http\Controllers\ArtisanSpaceController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\PartnerDashboardController;
use App\Http\Controllers\PartnerEventController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use App\Http\Controllers\ExperienceController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KkiapayController;
use App\Http\Controllers\LearnController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\VisitorController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\StoryController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\MomentController;
use App\Http\Controllers\SavoirFairePublicController;
use App\Http\Controllers\Api\PitchlabFeaturesController;
use App\Http\Controllers\ArtisanApplicationController;
use App\Http\Controllers\ActorRequestController;
use App\Http\Controllers\Admin\AdminArtisanApplicationController;
use App\Http\Controllers\Admin\AdminActorRequestController;
use App\Http\Controllers\FeatureController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes Publiques (lecture seule)
|--------------------------------------------------------------------------
*/
Route::match(['get', 'post'], '/locale/{locale}', function (string $locale) {
    if (!in_array($locale, ['fr', 'en'])) {
        abort(400);
    }
    Session::put('locale', $locale);
    App::setLocale($locale);
    return redirect()->back();
})->name('locale.switch');

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/artisans', [ArtisanPublicController::class, 'index'])->name('artisans.index');

// ─── ƉƆKUN Bridge · Voice · Learn — accès réservés aux membres vérifiés ──
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/artisans/{artisan}/bridge', [FeatureController::class, 'showBridge'])->name('features.bridge.page');
    Route::get('/artisans/{artisan}/voice',  [FeatureController::class, 'showVoice'])->name('features.voice.page');
    Route::get('/artisans/{artisan}/learn',  [FeatureController::class, 'showLearn'])->name('features.learn.page');

    Route::get('/learn',                     [LearnController::class, 'index'])->name('learn.index');
    Route::get('/learn/{course}',            [LearnController::class, 'course'])->name('learn.course');
    Route::get('/learn/{course}/{lesson}',   [LearnController::class, 'play'])->name('learn.play');
});

Route::get('/artisans/{id}', [ArtisanPublicController::class, 'show'])->whereNumber('id')->name('artisans.show');
Route::get('/savoir-faire',        [SavoirFairePublicController::class, 'index'])->name('savoir-faire.index');
Route::get('/savoir-faire/{slug}', [SavoirFairePublicController::class, 'show'])->name('savoir-faire.show');
Route::get('/experiences',         [ExperienceController::class, 'index'])->name('experiences.index');

// ─── ƉƆKUN Marketplace ────────────────────────────────────────
Route::prefix('marche')->name('marketplace.')->group(function () {
    Route::get('/', [MarketplaceController::class, 'index'])->name('index');
    Route::get('/paiement/callback', [MarketplaceController::class, 'paymentCallback'])->name('payment.callback');
    Route::get('/commandes/{token}', [MarketplaceController::class, 'order'])->name('order');
    Route::post('/commandes/{token}/payer', [MarketplaceController::class, 'pay'])
        ->middleware('throttle:10,1')->name('pay');
    Route::get('/{product:slug}/commander', [MarketplaceController::class, 'checkout'])->name('checkout');
    Route::post('/{product:slug}/commander', [MarketplaceController::class, 'store'])
        ->middleware('throttle:10,1')->name('store');
    Route::get('/{product:slug}', [MarketplaceController::class, 'show'])->name('show');
});

// ─── Événements culturels & touristiques ───────────────────────
Route::get('/evenements', [EventController::class, 'index'])->name('events.index');
Route::get('/evenements/{event:slug}', [EventController::class, 'show'])->name('events.show');
Route::post('/evenements/{event:slug}/inscription', [EventController::class, 'register'])
    ->middleware('throttle:10,1')->name('events.register');

Route::get('/moments',         [MomentController::class, 'index'])->name('moments.index');
Route::get('/moments/{share_token}', [MomentController::class, 'show'])->name('moments.show');

// ─── ƉƆKUN Stories (BD interactives) ──────────────────────────
// ─── Glossaire culturel ƉƆKUN ────────────────────────────────
Route::get('/glossaire', [\App\Http\Controllers\GlossaryController::class, 'index'])->name('glossary.index');

// Suivi first-party des CTA de la welcome (alimente le Pilotage admin).
Route::post('/welcome-click', [\App\Http\Controllers\WelcomeClickController::class, 'store'])
    ->middleware('throttle:60,1')
    ->name('welcome.click');

Route::get('/stories', [StoryController::class, 'index'])->name('stories.index');
Route::get('/stories/{story:slug}', [StoryController::class, 'show'])->name('stories.show');
Route::post('/stories/{story}/complete', [StoryController::class, 'complete'])
    ->middleware('auth')
    ->name('stories.complete');
Route::get('/carte',               [MapController::class, 'index'])->name('carte');

// ─── Parcours culturels (itinéraires guidés) ─────────────────────
Route::get('/parcours', [CulturalRouteController::class, 'index'])->name('cultural-routes.index');
Route::get('/parcours/{culturalRoute:slug}', [CulturalRouteController::class, 'show'])->name('cultural-routes.show');

// ─── ƉƆKUN Learn ─────────────────────────────────────────────
// ─── ƉƆKUN Learn ─────────────────────────────────────────────
Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/learn/{lesson}/complete', [LearnController::class, 'complete'])->name('learn.complete');
});

// ─── ƉƆKUN Play (mini-jeu) ────────────────────────────────────
Route::get('/jouer', [\App\Http\Controllers\PlayController::class, 'index'])->name('play.index');
Route::post('/jouer/guess', [\App\Http\Controllers\PlayController::class, 'guess'])->name('play.guess');
Route::post('/jouer/object', [\App\Http\Controllers\PlayController::class, 'object'])->name('play.object');
Route::post('/jouer/order', [\App\Http\Controllers\PlayController::class, 'order'])->name('play.order');
Route::post('/jouer/quiz', [\App\Http\Controllers\PlayController::class, 'quiz'])->name('play.quiz');

// ── Candidature artisan (auth + vérifié) ─────────────────────
Route::middleware(['auth', 'verified'])->prefix('devenir-artisan')->name('artisan.')->group(function () {
    Route::get('/', [ArtisanApplicationController::class, 'showForm'])->name('apply');
    Route::post('/', [ArtisanApplicationController::class, 'submit'])->name('apply.submit');
    Route::get('/confirmation', [ArtisanApplicationController::class, 'confirmation'])->name('apply.confirmation');
});

// ── Rejoindre ƉƆKUN (guide, institution, chercheur, partenaire) ─
Route::prefix('rejoindre')->name('actor-requests.')->group(function () {
    Route::get('/', [ActorRequestController::class, 'showForm'])->name('form');
    Route::post('/', [ActorRequestController::class, 'submit'])->name('submit');
    Route::get('/confirmation', [ActorRequestController::class, 'confirmation'])->name('confirmation');
});

// ─── Espace visiteur / touriste ──────────────────────────────
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/mon-voyage', [VisitorController::class, 'profile'])->name('visitor.profile');
    Route::get('/mon-voyage/passeport', [VisitorController::class, 'passport'])->name('visitor.passport');
    Route::post('/favoris/{artisan}', [VisitorController::class, 'toggleFavorite'])->name('visitor.favorites.toggle');
});

Route::get('/a-propos', function () {
    return view('pages.about');
})->name('about');

Route::get('/contact', function () {
    return view('pages.contact');
})->name('contact');

Route::view('/mentions-legales', 'pages.legal.mentions')->name('legal.mentions');
Route::view('/politique-de-confidentialite', 'pages.legal.privacy')->name('legal.privacy');

Route::post('/contact', function (\Illuminate\Http\Request $request) {
    $data = $request->validate([
        'name'    => 'required|string|max:255',
        'email'   => 'required|email',
        'subject' => 'required|string|max:255',
        'message' => 'required|string|max:5000',
    ]);
    try {
        \Illuminate\Support\Facades\Mail::to('contact@dokun.bj')
            ->queue(new \App\Mail\ContactFormMail(
                $data['name'], $data['email'], $data['subject'], $data['message']
            ));
    } catch (\Throwable $e) {
        // En local/dev : on n'interrompt pas l'utilisateur si le mail échoue
    }
    return back()->with('contact_success', true);
})->middleware('throttle:3,1')->name('contact.send');

// ── Billet QR public (pas d'auth — le QR est le token)
Route::get('/reservations/{token}', [ReservationController::class, 'showByToken'])->name('reservations.receipt');

// ── Webhook FedaPay (sans CSRF)
Route::post('/api/fedapay/webhook', [PaymentController::class, 'webhook'])
    ->name('fedapay.webhook')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class]);

// ── Callback FedaPay (redirection depuis la page de paiement)
Route::get('/payment/callback', [PaymentController::class, 'callback'])->name('payment.callback');

// ── KKiaPay : checkout local, callback et webhook
Route::get('/paiement/kkiapay/callback', [KkiapayController::class, 'callback'])
    ->middleware('throttle:30,1')
    ->name('kkiapay.callback');
Route::get('/paiement/kkiapay/{reference}', [KkiapayController::class, 'checkout'])
    ->name('kkiapay.checkout');
Route::post('/api/kkiapay/webhook', [KkiapayController::class, 'webhook'])
    ->name('kkiapay.webhook')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class]);

/*
|--------------------------------------------------------------------------
| Routes Authentifiées — Réservation & Paiement
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    // Réservation — auth obligatoire
    Route::get('/artisans/{artisan_id}/reserver', [PaymentController::class, 'showConfirmation'])->whereNumber('artisan_id')->name('payment.confirm');
    Route::post('/artisans/{artisan_id}/pay', [PaymentController::class, 'initiate'])->whereNumber('artisan_id')->name('payment.initiate');

    // Scan QR (artisan ou admin)
    Route::match(['get', 'post'], '/reservations/{token}/scan', [ReservationController::class, 'scan'])
        ->name('reservations.scan');
});

/*
|--------------------------------------------------------------------------
| Routes Authentifiées — Profil & Avis
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile',    [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile',  [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Avis
    Route::get('/reservations/{reservation_id}/avis', [ReviewController::class, 'create'])->name('reviews.create');
    Route::post('/avis', [ReviewController::class, 'store'])->name('reviews.store');

    // ƉƆKUN Moments (shorts post-expérience)
    Route::get('/reservations/{reservation_id}/moment', [MomentController::class, 'create'])->name('moments.create');
    Route::post('/moments', [MomentController::class, 'store'])->name('moments.store');
});

/*
|--------------------------------------------------------------------------
| Espace Artisan (role: artisan)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:artisan'])->prefix('mon-atelier')->name('artisan-space.')->group(function () {
    Route::get('/', [ArtisanSpaceController::class, 'index'])->name('index');
    Route::get('/profil', [ArtisanSpaceController::class, 'editProfile'])->name('edit-profile');
    Route::put('/profil', [ArtisanSpaceController::class, 'updateProfile'])->name('update-profile');
    Route::patch('/reservations/{reservation}', [ArtisanSpaceController::class, 'updateReservation'])->name('reservations.update');

    // Médias
    Route::post('/media', [MediaController::class, 'store'])->name('media.store');
    Route::delete('/media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');

    // Voix
    Route::post('/voice/{artisan}/upload', [PitchlabFeaturesController::class, 'uploadVoice'])->name('voice.upload');
    Route::patch('/voice/{archiveId}', [PitchlabFeaturesController::class, 'updateVoiceArchive'])->name('voice.update');
    Route::delete('/voice/{archiveId}', [PitchlabFeaturesController::class, 'deleteVoiceArchive'])->name('voice.delete');

    // Photo de profil
    Route::post('/photo', [ArtisanSpaceController::class, 'uploadPhoto'])->name('photo.upload');

    // Réservation — JSON API (AJAX)
    Route::patch('/reservations/{reservation}/status-json', [ArtisanSpaceController::class, 'updateReservationStatus'])->name('reservations.status-json');

    // Boutique marketplace
    Route::prefix('boutique')->name('products.')->group(function () {
        Route::get('/', [ArtisanProductController::class, 'index'])->name('index');
        Route::get('/creer', [ArtisanProductController::class, 'create'])->name('create');
        Route::post('/', [ArtisanProductController::class, 'store'])->name('store');
        Route::get('/{product}/modifier', [ArtisanProductController::class, 'edit'])->name('edit');
        Route::put('/{product}', [ArtisanProductController::class, 'update'])->name('update');
        Route::delete('/{product}', [ArtisanProductController::class, 'destroy'])->name('destroy');
        Route::patch('/{product}/toggle', [ArtisanProductController::class, 'toggle'])->name('toggle');
    });
    Route::get('/commandes', [ArtisanProductController::class, 'orders'])->name('orders');
    Route::patch('/commandes/lignes/{item}', [ArtisanProductController::class, 'updateOrderItem'])->name('orders.item');
});

/*
|--------------------------------------------------------------------------
| Espace Partenaire (guides, hôtels, agences, institutions, chercheurs)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:partner,guide,institution,researcher'])
    ->prefix('partenaire')->name('partner.')->group(function () {
        Route::get('/', [PartnerDashboardController::class, 'index'])->name('dashboard');
        Route::patch('/profil', [PartnerDashboardController::class, 'updateProfile'])->name('profile.update');

        Route::get('/evenements', [PartnerEventController::class, 'index'])->name('events.index');
        Route::get('/evenements/creer', [PartnerEventController::class, 'create'])->name('events.create');
        Route::post('/evenements', [PartnerEventController::class, 'store'])->name('events.store');
        Route::get('/evenements/{event}/modifier', [PartnerEventController::class, 'edit'])->name('events.edit');
        Route::put('/evenements/{event}', [PartnerEventController::class, 'update'])->name('events.update');
        Route::delete('/evenements/{event}', [PartnerEventController::class, 'destroy'])->name('events.destroy');
        Route::get('/evenements/{event}/inscriptions', [PartnerEventController::class, 'registrations'])->name('events.registrations');
    });

/*
|--------------------------------------------------------------------------
| Admin (role: admin)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/reservations', [ReservationAdminController::class, 'index'])->name('reservations.index');
    Route::patch('/reservations/{reservation}/status', [ReservationAdminController::class, 'updateStatus'])->name('reservations.updateStatus');
    Route::patch('/artisans/{artisan}/toggle', [ArtisanAdminController::class, 'toggleStatus'])->name('artisans.toggle');
    Route::resource('artisans',      ArtisanAdminController::class);
    Route::resource('categories',    CategoryAdminController::class);
    Route::resource('savoir-faires', SavoirFaireAdminController::class);
    Route::patch('/savoir-faires/{savoirFaire}/featured', [SavoirFaireAdminController::class, 'toggleFeatured'])->name('savoir-faires.featured');
    Route::resource('experiences',   ExperienceAdminController::class)->except(['show']);
    Route::patch('/experiences/{experience}/toggle', [ExperienceAdminController::class, 'toggle'])->name('experiences.toggle');
    Route::get('/carte', [MapController::class, 'adminMap'])->name('map');
    Route::get('/avis', [ReviewController::class, 'adminIndex'])->name('reviews.index');
    Route::patch('/avis/{review}/moderate', [ReviewController::class, 'adminModerate'])->name('reviews.moderate');

    // ƉƆKUN Moments — modération
    Route::get('/moments', [MomentController::class, 'adminIndex'])->name('admin.moments.index');
    Route::patch('/moments/{moment}/moderate', [MomentController::class, 'adminModerate'])->name('moments.moderate');

    // Médias
    Route::get('/media', [MediaAdminController::class, 'index'])->name('media.index');
    Route::patch('/media/{media}/moderate', [MediaAdminController::class, 'moderate'])->name('media.moderate');
    Route::delete('/media/{media}', [MediaAdminController::class, 'destroyMedia'])->name('media.destroy');
    Route::patch('/audio/{archiveId}/moderate', [MediaAdminController::class, 'moderateAudio'])->name('media.moderate-audio');
    Route::patch('/audio/{archiveId}', [MediaAdminController::class, 'updateAudio'])->name('media.update-audio');

    // Utilisateurs & rôles (tous les acteurs de la plateforme)
    Route::get('/users', [UserAdminController::class, 'index'])->name('users.index');
    Route::post('/users', [UserAdminController::class, 'store'])->name('users.store');
    Route::patch('/users/{user}/role', [UserAdminController::class, 'updateRole'])->name('users.role');
    Route::post('/users/{user}/verify-email', [UserAdminController::class, 'verifyEmail'])->name('users.verify');
    Route::delete('/users/{user}', [UserAdminController::class, 'destroy'])->name('users.destroy');

    // Candidatures artisans
    Route::get('/applications', [AdminArtisanApplicationController::class, 'index'])->name('applications.index');
    Route::get('/applications/{application}', [AdminArtisanApplicationController::class, 'show'])->name('applications.show');
    Route::post('/applications/{application}/approve', [AdminArtisanApplicationController::class, 'approve'])->name('applications.approve');
    Route::post('/applications/{application}/reject', [AdminArtisanApplicationController::class, 'reject'])->name('applications.reject');

    // Demandes d'acteurs (guide, institution, chercheur, partenaire)
    Route::get('/actor-requests', [AdminActorRequestController::class, 'index'])->name('actor-requests.index');
    Route::get('/actor-requests/{actorRequest}', [AdminActorRequestController::class, 'show'])->name('actor-requests.show');
    Route::post('/actor-requests/{actorRequest}/approve', [AdminActorRequestController::class, 'approve'])->name('actor-requests.approve');
    Route::post('/actor-requests/{actorRequest}/reject', [AdminActorRequestController::class, 'reject'])->name('actor-requests.reject');

    // Quartiers
    Route::get('/quartiers', [QuartierAdminController::class, 'index'])->name('quartiers.index');
    Route::post('/quartiers', [QuartierAdminController::class, 'store'])->name('quartiers.store');
    Route::patch('/quartiers/{quartier}', [QuartierAdminController::class, 'update'])->name('quartiers.update');
    Route::delete('/quartiers/{quartier}', [QuartierAdminController::class, 'destroy'])->name('quartiers.destroy');

    // Profil artisan — modération
    Route::patch('/artisans/{artisan}/approve-profile', [ArtisanAdminController::class, 'approveProfile'])->name('artisans.approve-profile');
    Route::patch('/artisans/{artisan}/reject-profile', [ArtisanAdminController::class, 'rejectProfile'])->name('artisans.reject-profile');

    // Marketplace — produits, commandes, reversements
    Route::get('/products', [ProductAdminController::class, 'index'])->name('products.index');
    Route::patch('/products/{product}/toggle', [ProductAdminController::class, 'toggle'])->name('products.toggle');
    Route::patch('/products/{product}/featured', [ProductAdminController::class, 'toggleFeatured'])->name('products.featured');
    Route::delete('/products/{product}', [ProductAdminController::class, 'destroy'])->name('products.destroy');
    Route::get('/orders', [OrderAdminController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderAdminController::class, 'show'])->name('orders.show');
    Route::patch('/orders/{order}/status', [OrderAdminController::class, 'updateStatus'])->name('orders.status');
    Route::get('/payouts', [PayoutAdminController::class, 'index'])->name('payouts.index');
    Route::patch('/payouts/{payout}/status', [PayoutAdminController::class, 'updateStatus'])->name('payouts.status');

    // Événements — modération
    Route::get('/events', [EventAdminController::class, 'index'])->name('events.index');
    Route::patch('/events/{event}/status', [EventAdminController::class, 'updateStatus'])->name('events.status');
    Route::patch('/events/{event}/featured', [EventAdminController::class, 'toggleFeatured'])->name('events.featured');
    Route::delete('/events/{event}', [EventAdminController::class, 'destroy'])->name('events.destroy');

    Route::get('/stories', [StoryAdminController::class, 'index'])->name('stories.index');
    Route::get('/stories/create', [StoryAdminController::class, 'create'])->name('stories.create');
    Route::post('/stories', [StoryAdminController::class, 'store'])->name('stories.store');
    Route::get('/stories/{story}/edit', [StoryAdminController::class, 'edit'])->name('stories.edit');
    Route::put('/stories/{story}', [StoryAdminController::class, 'update'])->name('stories.update');
    Route::patch('/stories/{story}/publish', [StoryAdminController::class, 'togglePublished'])->name('stories.publish');
    Route::delete('/stories/{story}', [StoryAdminController::class, 'destroy'])->name('stories.destroy');

    // Parcours culturels — itinéraires guidés
    Route::get('/cultural-routes', [CulturalRouteAdminController::class, 'index'])->name('cultural-routes.index');
    Route::get('/cultural-routes/create', [CulturalRouteAdminController::class, 'create'])->name('cultural-routes.create');
    Route::post('/cultural-routes', [CulturalRouteAdminController::class, 'store'])->name('cultural-routes.store');
    Route::get('/cultural-routes/{culturalRoute}/edit', [CulturalRouteAdminController::class, 'edit'])->name('cultural-routes.edit');
    Route::put('/cultural-routes/{culturalRoute}', [CulturalRouteAdminController::class, 'update'])->name('cultural-routes.update');
    Route::patch('/cultural-routes/{culturalRoute}/publish', [CulturalRouteAdminController::class, 'togglePublished'])->name('cultural-routes.publish');
    Route::delete('/cultural-routes/{culturalRoute}', [CulturalRouteAdminController::class, 'destroy'])->name('cultural-routes.destroy');

    // Glossaire culturel
    Route::resource('glossary', \App\Http\Controllers\Admin\GlossaryAdminController::class)->except(['show']);
    Route::patch('/glossary/{glossary}/toggle', [\App\Http\Controllers\Admin\GlossaryAdminController::class, 'toggleActive'])->name('glossary.toggle');

    // Actualités de la welcome
    Route::resource('news', \App\Http\Controllers\Admin\NewsAdminController::class)->except(['show']);
    Route::patch('/news/{news}/toggle', [\App\Http\Controllers\Admin\NewsAdminController::class, 'toggleActive'])->name('news.toggle');

    // Pilotage & paramètres (commissions)
    Route::get('/pilotage', [\App\Http\Controllers\Admin\AnalyticsAdminController::class, 'index'])->name('analytics.index');
    Route::get('/parametres', [\App\Http\Controllers\Admin\SettingsAdminController::class, 'index'])->name('settings.index');
    Route::put('/parametres', [\App\Http\Controllers\Admin\SettingsAdminController::class, 'update'])->name('settings.update');
    Route::patch('/parametres', [\App\Http\Controllers\Admin\SettingsAdminController::class, 'update']);
});

/*
|--------------------------------------------------------------------------
| ƉƆKUN Features API — Bridge (auth obligatoire)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->prefix('features')->name('features.')->group(function () {
    Route::get('/bridge/{artisan}/history', [PitchlabFeaturesController::class, 'getBridgeHistory'])->name('bridge.history');
    Route::post('/bridge/{artisan}',        [PitchlabFeaturesController::class, 'bridgeChat'])
        ->middleware('throttle:10,1')
        ->name('bridge');

    Route::post('/assistant/chat', [AssistantController::class, 'chat'])
        ->middleware('throttle:15,1')
        ->name('assistant.chat');
    Route::post('/assistant/confirm-booking', [AssistantController::class, 'confirmBooking'])
        ->name('assistant.confirm-booking');
});

Route::middleware('auth')->get('/assistant', [AssistantController::class, 'index'])->name('assistant.index');

// API consultation — membres uniquement (pages déjà protégées)
Route::middleware('auth')->prefix('features')->name('features.')->group(function () {
    Route::get('/voice/{artisan}/archives', [PitchlabFeaturesController::class, 'getVoiceArchives'])->name('voice.archives');
    Route::get('/learn/{artisan}', [PitchlabFeaturesController::class, 'getLearningWords'])->name('learn');
    Route::post('/translate', [PitchlabFeaturesController::class, 'translateText'])->name('translate');
});

require __DIR__.'/auth.php';
