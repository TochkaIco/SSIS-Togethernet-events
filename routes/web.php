<?php

declare(strict_types=1);

use App\Http\Controllers\EventController;
use App\Http\Controllers\OAuthController;
use App\Http\Controllers\QrTagController;
use App\Http\Controllers\SitemapController;
use App\Livewire\AboutPage;
use App\Livewire\AcceptTerms;
use App\Livewire\Admin\AdminFeedbackView;
use App\Livewire\Admin\AdminGlobalLogs;
use App\Livewire\Admin\AppConfigurationPage;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\DeviceManagement;
use App\Livewire\Admin\Events\EventShow as AdminShow;
use App\Livewire\Admin\Events\Index as AdminEventsIndex;
use App\Livewire\Admin\Events\ParticipantProfile;
use App\Livewire\Admin\Meetings\Index;
use App\Livewire\Admin\Meetings\Protocol;
use App\Livewire\Admin\Meetings\Show;
use App\Livewire\Admin\Panten\Index as PantHome;
use App\Livewire\Admin\UserImpersonationPage;
use App\Livewire\Admin\UserManagement;
use App\Livewire\Admin\UserProfile;
use App\Livewire\AirQuality;
use App\Livewire\Documentation;
use App\Livewire\Events\EventShow as PublicEventShow;
use App\Livewire\Events\Index as PublicEvents;
use App\Livewire\Events\TvView;
use App\Livewire\UserFeedbackView;
use Illuminate\Support\Facades\Route;

Route::view('/', 'homepage')->name('home');
Route::view('/faq', 'faq')->name('faq');
Route::get('/about', AboutPage::class)->name('about');
Route::view('/legal', 'legal')->name('legal');

// Sitemap route
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

Route::middleware(['tos.accepted'])->group(function () {
    Route::get('/events', PublicEvents::class)->name('events');
    Route::get('/events/{event}', PublicEventShow::class)->name('event.show');
    Route::get('/events/{event}/tv', TvView::class)->name('event.tv');

    Route::get('/air-quality', AirQuality::class)->name('air-quality');
});

Route::get('/terms/accept', AcceptTerms::class)->name('terms.accept')->middleware(['auth']);

Route::middleware(['auth', 'verified', 'tos.accepted'])->group(function () {
    Route::get('/my-feedback', UserFeedbackView::class)->name('user.feedback');

    Route::middleware(['auth', 'can:view articles'])->group(function () {
        Route::get('/admin/dashboard', Dashboard::class)->name('admin.dashboard');
        Route::get('/admin/events', AdminEventsIndex::class)->name('admin.events');
        Route::get('/admin/events/{event}', AdminShow::class)->name('admin.event.show');

        Route::get('/admin/meetings', Index::class)->name('admin.meetings.index');
        Route::get('/admin/meetings/{meeting}', Show::class)->name('admin.meetings.show');
        Route::get('/admin/meetings/{meeting}/protocol', Protocol::class)->name('admin.meetings.protocol');
    });
    Route::middleware(['auth', 'can:create articles'])->group(function () {
        Route::post('/admin/events/create', [EventController::class, 'store'])->name('admin.event.store');
    });
    Route::middleware(['auth', 'can:edit articles'])->group(function () {
        Route::patch('admin/events/{event}/update', [EventController::class, 'update'])->name('admin.event.update');
        Route::delete('admin/events/{event}/destroy', [EventController::class, 'destroy'])->name('admin.event.destroy');
    });
    Route::middleware(['auth', 'can:manage panten'])->group(function () {
        Route::get('/admin/panten', PantHome::class)->name('admin.panten.index');
    });
    Route::middleware(['auth', 'can:manage users'])->group(function () {
        Route::get('/admin/users', UserManagement::class)->name('admin.users');
        Route::get('/admin/users/{user}', UserProfile::class)->name('admin.user.profile');
        Route::get('/admin/events/{event}/participants/{userId}', ParticipantProfile::class)->name('admin.event.participant.profile');
    });
    Route::middleware(['auth', 'can:manage api keys'])->group(function () {
        Route::get('/admin/devices', DeviceManagement::class)->name('admin.devices');
    });
    Route::get('/admin/config', AppConfigurationPage::class)
        ->middleware('can:configure pages')->name('admin.app.config');
    Route::get('/admin/feedback', AdminFeedbackView::class)
        ->middleware('role:admin|super-admin|maintainer')->name('admin.feedback');

    Route::get('/admin/logs', AdminGlobalLogs::class)->middleware('can:view global logs')->name('admin.logs');

    Route::middleware(['auth', 'can:impersonate users'])->group(function () {
        Route::get('/admin/user_impersonation', UserImpersonationPage::class)->name('admin.impersonation-page');
    });

    Route::get('/docs/{page?}', Documentation::class)->middleware('can:dev')->name('docs');

    Route::get('/tag/{token}', [QrTagController::class, 'confirm'])->name('qr_tag.confirm');
    Route::post('/tag/{token}', [QrTagController::class, 'scan'])->name('qr_tag.scan');

    Route::impersonate();
});

Route::middleware(['guest'])->group(function () {
    Route::get('/auth/redirect', [OAuthController::class, 'redirect'])->name('auth.login');
    Route::get('/api/auth/callback', [OAuthController::class, 'callback'])->name('login.callback');
});

require __DIR__.'/settings.php';
