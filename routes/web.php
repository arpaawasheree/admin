<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DashboardMusicController;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MiscellaneousController;
use App\Http\Controllers\PublicArticleController;
use App\Http\Controllers\PublicMusicController;
use App\Http\Controllers\PublicWorksController;
use App\Http\Controllers\RecruitmentController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\SiteMediaController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VisionController;
use App\Http\Controllers\WebsiteTextController;
use App\Http\Controllers\WorkController;
use App\Http\Middleware\AdminBasicAuth;
use App\Http\Middleware\HasPermission;
use App\Http\Middleware\PublicMaintenance;
use App\Http\Middleware\RequireDeveloper;
use Illuminate\Support\Facades\Route;

Route::middleware(PublicMaintenance::class)->group(function () {
    Route::get('/', function () {
        return view('welcome', ['page' => 'home']);
    })->name('home');

    Route::get('/visi-misi', function () {
        return view('welcome', ['page' => 'vision']);
    })->name('vision');

    Route::get('/anggota', function () {
        return view('welcome', ['page' => 'members']);
    })->name('members');

    Route::get('/faq', function () {
        return view('welcome', ['page' => 'faq']);
    })->name('faq');

    Route::get('/karya', [PublicWorksController::class, 'index'])->name('works');

    // Pendaftaran calon Administrator (halaman tanpa navbar/footer utama).
    Route::get('/pendaftaran', function () {
        return view('welcome', ['page' => 'recruitment']);
    })->name('recruitment');
    Route::post('/pendaftaran', [RecruitmentController::class, 'store'])->middleware('throttle:5,1')->name('recruitment.store');

    Route::get('/artikel', [PublicArticleController::class, 'index'])->name('articles.public.index');
    Route::get('/artikel/{slug}', [PublicArticleController::class, 'show'])->name('articles.public.show');

    // Kotak Aspirasi anonim (throttle anti-spam).
    Route::post('/aspirasi', [SiteController::class, 'storeAspirasi'])->middleware('throttle:10,1')->name('aspirasi.store');

    // Music Player publik: hanya lagu published yang ditempatkan untuk website utama.
    Route::get('/musik/tracks', [PublicMusicController::class, 'index'])->middleware('throttle:60,1')->name('music.public.tracks');
    Route::get('/musik/tracks/{track}/audio', [PublicMusicController::class, 'audio'])->name('music.public.audio');
    Route::get('/musik/tracks/{track}/cover', [PublicMusicController::class, 'cover'])->name('music.public.cover');
});

// Peta situs untuk Google Search Console & mesin pencari.
// Sengaja di LUAR PublicMaintenance agar tetap 200 saat situs dalam perawatan.
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

// Admin aspirasi lama (HTTP Basic Auth). Tetap hidup berdampingan.
Route::middleware([AdminBasicAuth::class, 'throttle:60,1'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/aspirasi', [SiteController::class, 'adminAspirasi'])->name('aspirasi.index');
    Route::patch('/aspirasi/{aspiration}/read', [SiteController::class, 'markAspirasiRead'])->name('aspirasi.read');
});

// Autentikasi dashboard (session). Username + password level (tanpa dropdown level).
Route::get('/login', [AuthController::class, 'showLogin'])->middleware('guest')->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('guest')->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Dashboard (butuh login + permission).
Route::middleware(['auth', 'throttle:dashboard'])->prefix('dashboard')->name('dashboard.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->middleware(HasPermission::class.':dashboard.view')->name('index');
    Route::get('/search', [DashboardController::class, 'search'])->middleware(HasPermission::class.':dashboard.view')->name('search');
    Route::get('/sessions', [DashboardController::class, 'sessions'])->middleware([HasPermission::class.':settings.manage', RequireDeveloper::class])->name('sessions');
    Route::delete('/sessions', [DashboardController::class, 'revokeSessions'])->middleware([HasPermission::class.':settings.manage', RequireDeveloper::class, 'throttle:10,1'])->name('sessions.revoke');

    Route::get('miscellaneous', [MiscellaneousController::class, 'index'])->middleware(HasPermission::class.':dashboard.view')->name('miscellaneous.index');
    Route::post('miscellaneous/apps', [MiscellaneousController::class, 'store'])->middleware([HasPermission::class.':dashboard.view', RequireDeveloper::class, 'throttle:10,1'])->name('miscellaneous.store');
    Route::patch('miscellaneous/apps/{app}/status', [MiscellaneousController::class, 'updateStatus'])->middleware([HasPermission::class.':dashboard.view', RequireDeveloper::class])->name('miscellaneous.status');
    Route::delete('miscellaneous/apps/{app}', [MiscellaneousController::class, 'destroy'])->middleware([HasPermission::class.':dashboard.view', RequireDeveloper::class, 'throttle:10,1'])->name('miscellaneous.destroy');
    Route::get('miscellaneous/apps/{app}/download', [MiscellaneousController::class, 'download'])
        ->middleware(HasPermission::class.':dashboard.view')
        ->name('miscellaneous.download');
    Route::get('miscellaneous/apps/{app}/content/{path?}', [MiscellaneousController::class, 'content'])
        ->middleware(HasPermission::class.':dashboard.view')
        ->where('path', '.*')
        ->name('miscellaneous.content');

    // Perpustakaan musik: semua level dengan music.view boleh melihat daftar;
    // hanya Developer/Penanggung Jawab dengan music.manage yang boleh mengubah.
    Route::get('music', [DashboardMusicController::class, 'index'])->middleware(HasPermission::class.':music.view')->name('music.index');
    Route::get('music/library', [DashboardMusicController::class, 'library'])->middleware(HasPermission::class.':music.view')->name('music.library');
    Route::get('music/tracks', [DashboardMusicController::class, 'tracks'])->middleware(HasPermission::class.':music.view')->name('music.tracks');
    Route::post('music/tracks', [DashboardMusicController::class, 'store'])->middleware([HasPermission::class.':music.manage', 'throttle:30,1'])->name('music.store');
    Route::put('music/tracks/{track}', [DashboardMusicController::class, 'update'])->middleware([HasPermission::class.':music.manage', 'throttle:30,1'])->name('music.update');
    Route::delete('music/tracks/{track}', [DashboardMusicController::class, 'destroy'])->middleware([HasPermission::class.':music.manage', 'throttle:30,1'])->name('music.destroy');
    Route::get('music/tracks/{track}/audio', [DashboardMusicController::class, 'audio'])->middleware(HasPermission::class.':music.view')->name('music.audio');
    Route::get('music/tracks/{track}/cover', [DashboardMusicController::class, 'cover'])->middleware(HasPermission::class.':music.view')->name('music.cover');

    Route::get('media', [MediaController::class, 'index'])->middleware(HasPermission::class.':gallery.view')->name('media.index');
    Route::post('media', [MediaController::class, 'store'])->middleware(HasPermission::class.':gallery.manage')->name('media.store');
    Route::delete('media/{medium}', [MediaController::class, 'destroy'])->middleware(HasPermission::class.':gallery.manage')->name('media.destroy');
    Route::get('site-media', [SiteMediaController::class, 'index'])->middleware(HasPermission::class.':gallery.view')->name('site-media.index');
    Route::post('site-media', [SiteMediaController::class, 'store'])->middleware(HasPermission::class.':gallery.manage')->name('site-media.store');
    Route::get('site-media/{siteMedium}', [SiteMediaController::class, 'show'])->middleware(HasPermission::class.':gallery.view')->name('site-media.show');
    Route::put('site-media/{siteMedium}', [SiteMediaController::class, 'update'])->middleware(HasPermission::class.':gallery.manage')->name('site-media.update');
    Route::delete('site-media/{siteMedium}', [SiteMediaController::class, 'destroy'])->middleware(HasPermission::class.':gallery.manage')->name('site-media.destroy');
    Route::patch('site-media/{siteMedium}/move', [SiteMediaController::class, 'move'])->middleware(HasPermission::class.':gallery.manage')->name('site-media.move');
    Route::get('media-compressor', fn () => view('admin.media-compressor'))->middleware(HasPermission::class.':gallery.view')->name('media-compressor');
    Route::get('articles', [ArticleController::class, 'index'])->middleware(HasPermission::class.':articles.view')->name('articles.index');
    // Halaman Studio harus didefinisikan sebelum route parameter {article}.
    Route::get('articles/create', [ArticleController::class, 'createPage'])->middleware(HasPermission::class.':articles.manage')->name('articles.create');
    Route::get('articles/{article}/edit', [ArticleController::class, 'editPage'])->middleware(HasPermission::class.':articles.manage')->name('articles.edit');
    Route::post('articles', [ArticleController::class, 'store'])->middleware(HasPermission::class.':articles.manage')->name('articles.store');
    Route::post('articles/import-docx', [ArticleController::class, 'importDocx'])->middleware([HasPermission::class.':articles.manage', 'throttle:10,1'])->name('articles.import-docx');
    Route::post('articles/image-upload', [ArticleController::class, 'uploadImage'])->middleware([HasPermission::class.':articles.manage', 'throttle:30,1'])->name('articles.image-upload');
    Route::get('articles/{article}', [ArticleController::class, 'show'])->middleware(HasPermission::class.':articles.view')->name('articles.show');
    Route::put('articles/{article}', [ArticleController::class, 'update'])->middleware(HasPermission::class.':articles.manage')->name('articles.update');
    Route::delete('articles/{article}', [ArticleController::class, 'destroy'])->middleware(HasPermission::class.':articles.manage')->name('articles.destroy');
    Route::get('members', [MemberController::class, 'index'])->middleware(HasPermission::class.':members.view')->name('members.index');
    Route::post('members', [MemberController::class, 'store'])->middleware(HasPermission::class.':members.manage')->name('members.store');
    Route::get('members/{member}', [MemberController::class, 'show'])->middleware(HasPermission::class.':members.view')->name('members.show');
    Route::put('members/{member}', [MemberController::class, 'update'])->middleware(HasPermission::class.':members.manage')->name('members.update');
    Route::delete('members/{member}', [MemberController::class, 'destroy'])->middleware(HasPermission::class.':members.manage')->name('members.destroy');
    Route::get('works', [WorkController::class, 'index'])->middleware(HasPermission::class.':works.view')->name('works.index');
    Route::post('works', [WorkController::class, 'store'])->middleware(HasPermission::class.':works.manage')->name('works.store');
    Route::get('works/{work}', [WorkController::class, 'show'])->middleware(HasPermission::class.':works.view')->name('works.show');
    Route::put('works/{work}', [WorkController::class, 'update'])->middleware(HasPermission::class.':works.manage')->name('works.update');
    Route::delete('works/{work}', [WorkController::class, 'destroy'])->middleware(HasPermission::class.':works.manage')->name('works.destroy');
    Route::get('vision', [VisionController::class, 'index'])->middleware(HasPermission::class.':vision.manage')->name('vision.index');
    Route::post('vision', [VisionController::class, 'store'])->middleware(HasPermission::class.':vision.manage')->name('vision.store');
    Route::get('vision/chair', [VisionController::class, 'chair'])->middleware(HasPermission::class.':vision.manage')->name('vision.chair');
    Route::put('vision/chair', [VisionController::class, 'updateChair'])->middleware(HasPermission::class.':vision.manage')->name('vision.chair.update');
    Route::get('vision/{vision}', [VisionController::class, 'show'])->middleware(HasPermission::class.':vision.manage')->name('vision.show');
    Route::put('vision/{vision}', [VisionController::class, 'update'])->middleware(HasPermission::class.':vision.manage')->name('vision.update');
    Route::delete('vision/{vision}', [VisionController::class, 'destroy'])->middleware(HasPermission::class.':vision.manage')->name('vision.destroy');
    Route::patch('vision/{vision}/move', [VisionController::class, 'move'])->middleware(HasPermission::class.':vision.manage')->name('vision.move');
    Route::get('faqs', [FaqController::class, 'index'])->middleware(HasPermission::class.':faq.manage')->name('faqs.index');
    Route::post('faqs', [FaqController::class, 'store'])->middleware(HasPermission::class.':faq.manage')->name('faqs.store');
    Route::get('faqs/{faq}', [FaqController::class, 'show'])->middleware(HasPermission::class.':faq.manage')->name('faqs.show');
    Route::put('faqs/{faq}', [FaqController::class, 'update'])->middleware(HasPermission::class.':faq.manage')->name('faqs.update');
    Route::delete('faqs/{faq}', [FaqController::class, 'destroy'])->middleware(HasPermission::class.':faq.manage')->name('faqs.destroy');
    Route::patch('faqs/{faq}/move', [FaqController::class, 'move'])->middleware(HasPermission::class.':faq.manage')->name('faqs.move');
    Route::get('announcements', [AnnouncementController::class, 'index'])->middleware(HasPermission::class.':announcements.manage')->name('announcements.index');
    Route::post('announcements', [AnnouncementController::class, 'store'])->middleware(HasPermission::class.':announcements.manage')->name('announcements.store');
    Route::get('announcements/{announcement}', [AnnouncementController::class, 'show'])->middleware(HasPermission::class.':announcements.manage')->name('announcements.show');
    Route::put('announcements/{announcement}', [AnnouncementController::class, 'update'])->middleware(HasPermission::class.':announcements.manage')->name('announcements.update');
    Route::delete('announcements/{announcement}', [AnnouncementController::class, 'destroy'])->middleware(HasPermission::class.':announcements.manage')->name('announcements.destroy');
    Route::get('backup', [BackupController::class, 'index'])->middleware([HasPermission::class.':backup.manage', RequireDeveloper::class, 'throttle:10,1'])->name('backup.index');
    Route::get('backup/all.zip', [BackupController::class, 'exportAll'])->middleware([HasPermission::class.':backup.manage', RequireDeveloper::class, 'throttle:5,1'])->name('backup.all');
    Route::get('backup/{table}.csv', [BackupController::class, 'exportCsv'])->middleware([HasPermission::class.':backup.manage', RequireDeveloper::class, 'throttle:5,1'])->name('backup.csv');
    Route::get('backup/{table}.json', [BackupController::class, 'exportJson'])->middleware([HasPermission::class.':backup.manage', RequireDeveloper::class, 'throttle:5,1'])->name('backup.json');
    // FASE 1.5: route games.* dihapus total (controller, view, model ikut dihapus).
    Route::get('users', [UserController::class, 'index'])->middleware([HasPermission::class.':users.view', RequireDeveloper::class])->name('users.index');
    Route::post('users', [UserController::class, 'store'])->middleware([HasPermission::class.':users.manage', RequireDeveloper::class])->name('users.store');
    Route::get('users-export', [UserController::class, 'export'])->middleware([HasPermission::class.':users.manage', RequireDeveloper::class, 'throttle:10,1'])->name('users.export');
    Route::post('users/import/preview', [UserController::class, 'importPreview'])->middleware([HasPermission::class.':users.manage', RequireDeveloper::class, 'throttle:10,1'])->name('users.import.preview');
    Route::post('users/import', [UserController::class, 'importConfirm'])->middleware([HasPermission::class.':users.manage', RequireDeveloper::class, 'throttle:10,1'])->name('users.import.confirm');
    Route::post('users/{user}/reset-password', [UserController::class, 'resetPassword'])->middleware([HasPermission::class.':users.manage', RequireDeveloper::class, 'throttle:10,1'])->name('users.reset');
    Route::get('users/{user}', [UserController::class, 'show'])->middleware([HasPermission::class.':users.view', RequireDeveloper::class])->name('users.show');
    Route::put('users/{user}', [UserController::class, 'update'])->middleware([HasPermission::class.':users.manage', RequireDeveloper::class])->name('users.update');
    Route::delete('users/{user}', [UserController::class, 'destroy'])->middleware([HasPermission::class.':users.manage', RequireDeveloper::class])->name('users.destroy');
    Route::get('roles', [RoleController::class, 'index'])->middleware([HasPermission::class.':roles.view', RequireDeveloper::class])->name('roles.index');
    Route::post('roles', [RoleController::class, 'store'])->middleware([HasPermission::class.':roles.manage', RequireDeveloper::class])->name('roles.store');
    Route::put('roles/{role}', [RoleController::class, 'update'])->middleware([HasPermission::class.':roles.manage', RequireDeveloper::class])->name('roles.update');
    Route::delete('roles/{role}', [RoleController::class, 'destroy'])->middleware([HasPermission::class.':roles.manage', RequireDeveloper::class])->name('roles.destroy');
    Route::get('roles-meta/permissions', [RoleController::class, 'permissions'])->middleware([HasPermission::class.':roles.view', RequireDeveloper::class])->name('roles.permissions');
    Route::get('settings', [SettingController::class, 'index'])->middleware(HasPermission::class.':settings.manage')->name('settings.index');
    Route::put('settings', [SettingController::class, 'update'])->middleware(HasPermission::class.':settings.manage')->name('settings.update');
    Route::get('website-text', [WebsiteTextController::class, 'index'])->middleware(HasPermission::class.':settings.manage')->name('website-text.index');
    Route::put('website-text', [WebsiteTextController::class, 'update'])->middleware(HasPermission::class.':settings.manage')->name('website-text.update');
    Route::get('recruitment/status', [RecruitmentController::class, 'status'])->middleware(HasPermission::class.':recruitment.view')->name('recruitment.status');
    Route::put('recruitment/status', [RecruitmentController::class, 'updateStatus'])->middleware(HasPermission::class.':recruitment.manage')->name('recruitment.status.update');
    Route::get('recruitment/questions', [RecruitmentController::class, 'questions'])->middleware(HasPermission::class.':recruitment.view')->name('recruitment.questions');
    Route::post('recruitment/questions', [RecruitmentController::class, 'storeQuestion'])->middleware(HasPermission::class.':recruitment.manage')->name('recruitment.questions.store');
    Route::put('recruitment/questions/{question}', [RecruitmentController::class, 'updateQuestion'])->middleware(HasPermission::class.':recruitment.manage')->name('recruitment.questions.update');
    Route::delete('recruitment/questions/{question}', [RecruitmentController::class, 'destroyQuestion'])->middleware(HasPermission::class.':recruitment.manage')->name('recruitment.questions.destroy');
    Route::patch('recruitment/questions/{question}/move', [RecruitmentController::class, 'moveQuestion'])->middleware(HasPermission::class.':recruitment.manage')->name('recruitment.questions.move');
    Route::get('recruitment/applications', [RecruitmentController::class, 'applications'])->middleware(HasPermission::class.':recruitment.view')->name('recruitment.applications');
    Route::get('recruitment/applications-unread', [RecruitmentController::class, 'unreadCount'])->middleware(HasPermission::class.':recruitment.view')->name('recruitment.unread');
    Route::get('recruitment/applications/{application}', [RecruitmentController::class, 'showApplication'])->middleware(HasPermission::class.':recruitment.view')->name('recruitment.applications.show');
    Route::delete('recruitment/applications/{application}', [RecruitmentController::class, 'destroyApplication'])->middleware(HasPermission::class.':recruitment.manage')->name('recruitment.applications.destroy');
    Route::get('inbox/aspirasi', [InboxController::class, 'aspirations'])->middleware(HasPermission::class.':inbox.view')->name('inbox.aspirasi');
    Route::patch('inbox/aspirasi/{aspiration}', [InboxController::class, 'readAspiration'])->middleware(HasPermission::class.':inbox.manage');
    Route::delete('inbox/aspirasi/{aspiration}', [InboxController::class, 'destroyAspiration'])->middleware(HasPermission::class.':inbox.manage');
    Route::get('inbox/aspirasi-export', [InboxController::class, 'exportAspirasi'])->middleware([HasPermission::class.':inbox.manage', 'throttle:10,1'])->name('inbox.aspirasi-export');
    // FASE 1.3: log memakai logs.view (sebelumnya dashboard.view).
    Route::get('logs', [ActivityLogController::class, 'index'])->middleware(HasPermission::class.':logs.view')->name('logs.index');
    Route::get('logs-export', [ActivityLogController::class, 'export'])->middleware([HasPermission::class.':logs.view', 'throttle:10,1'])->name('logs.export');
    Route::view('/inbox', 'admin.inbox')->middleware(HasPermission::class.':inbox.view')->name('inbox');
    Route::view('/logs-page', 'admin.logs')->middleware(HasPermission::class.':logs.view')->name('logs.page');
    Route::view('/settings-page', 'admin.settings')->middleware(HasPermission::class.':settings.manage')->name('settings.page');
});
