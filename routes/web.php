<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Owner;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// ---------- Publik ----------
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/kost', [ListingController::class, 'index'])->name('listings.index');
Route::get('/kost/{listing}', [ListingController::class, 'show'])->name('listings.show');
Route::get('/paket-pemilik', [PageController::class, 'pricing'])->name('pricing');
Route::get('/kebijakan-privasi', [PageController::class, 'privacy'])->name('privacy');

Route::get('/bandingkan', [CompareController::class, 'index'])->name('compare.index');
Route::post('/bandingkan/{listing}', [CompareController::class, 'toggle'])->name('compare.toggle');
Route::delete('/bandingkan', [CompareController::class, 'clear'])->name('compare.clear');

// Webhook payment gateway (server-ke-server, diamankan signature)
Route::post('/webhook/payment', [WebhookController::class, 'payment'])->name('webhook.payment');

// ---------- Tamu ----------
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [LoginController::class, 'create'])->name('login');
    Route::post('/masuk', [LoginController::class, 'store'])->middleware('throttle:20,1');
    Route::get('/daftar', [RegisterController::class, 'create'])->name('register');
    Route::post('/daftar', [RegisterController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/auth/google', [GoogleController::class, 'redirect'])->middleware('throttle:20,1')->name('oauth.redirect');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->middleware('throttle:20,1')->name('oauth.callback');
    Route::get('/lupa-sandi', [PasswordController::class, 'request'])->name('password.request');
    Route::post('/lupa-sandi', [PasswordController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-sandi/{token}', [PasswordController::class, 'reset'])->name('password.reset');
    Route::post('/reset-sandi', [PasswordController::class, 'update'])->name('password.update');
});

// ---------- Semua pengguna yang sudah masuk ----------
Route::middleware('auth')->group(function () {
    Route::post('/keluar', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/sandi', [ProfileController::class, 'password'])->name('profile.password');
    Route::delete('/profil', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/live', [\App\Http\Controllers\LiveController::class, 'poll'])->middleware('throttle:60,1')->name('live.poll');
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.readAll');
    Route::get('/notifikasi/{id}', [NotificationController::class, 'read'])->name('notifications.read');

    Route::get('/kost/{listing}/hubungi', [ListingController::class, 'contact'])->name('listings.contact');
    Route::post('/kost/{listing}/laporkan', [ReportController::class, 'store'])->name('reports.store');
    Route::delete('/ulasan/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');
});

// ---------- Chat (mahasiswa & pemilik) ----------
Route::middleware(['auth', 'role:student,owner'])->group(function () {
    Route::get('/pesan', [ChatController::class, 'index'])->name('chat.index');
    Route::get('/kost/{listing}/tanya', [ChatController::class, 'start'])->name('chat.start');
    Route::get('/pesan/{listing}/{student}', [ChatController::class, 'show'])->whereNumber('student')->name('chat.show');
    Route::post('/pesan/{listing}/{student}', [ChatController::class, 'store'])->whereNumber('student')->middleware('throttle:20,1')->name('chat.store');
    Route::get('/pesan/{listing}/{student}/poll', [ChatController::class, 'poll'])->whereNumber('student')->middleware('throttle:60,1')->name('chat.poll');
});

// ---------- Mahasiswa ----------
Route::middleware(['auth', 'role:student'])->group(function () {
    Route::get('/favorit', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/favorit/{listing}', [FavoriteController::class, 'toggle'])->name('favorites.toggle');

    Route::get('/booking', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/kost/{listing}/booking', [BookingController::class, 'create'])->name('bookings.create');
    Route::post('/kost/{listing}/booking', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/booking/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::post('/booking/{booking}/bayar', [BookingController::class, 'pay'])->name('bookings.pay');
    Route::post('/booking/{booking}/batal', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::post('/booking/{booking}/komplain', [BookingController::class, 'complain'])->name('bookings.complain');

    Route::post('/kost/{listing}/ulasan', [ReviewController::class, 'store'])->name('reviews.store');
});

// ---------- Pemilik kost ----------
Route::prefix('pemilik')->name('owner.')->middleware(['auth', 'role:owner'])->group(function () {
    Route::get('/', [Owner\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/listing', [Owner\ListingController::class, 'index'])->name('listings.index');
    Route::get('/listing/baru', [Owner\ListingController::class, 'create'])->name('listings.create');
    Route::post('/listing', [Owner\ListingController::class, 'store'])->name('listings.store');
    Route::get('/listing/{listing}/ubah', [Owner\ListingController::class, 'edit'])->name('listings.edit');
    Route::put('/listing/{listing}', [Owner\ListingController::class, 'update'])->name('listings.update');
    Route::patch('/listing/{listing}/kamar', [Owner\ListingController::class, 'availability'])->name('listings.availability');
    Route::delete('/listing/{listing}', [Owner\ListingController::class, 'destroy'])->name('listings.destroy');

    Route::get('/booking', [Owner\BookingController::class, 'index'])->name('bookings.index');
    Route::post('/booking/{booking}/konfirmasi', [Owner\BookingController::class, 'confirm'])->name('bookings.confirm');
    Route::post('/booking/{booking}/checkin', [Owner\BookingController::class, 'checkIn'])->name('bookings.checkin');
    Route::post('/booking/{booking}/tolak', [Owner\BookingController::class, 'reject'])->name('bookings.reject');

    Route::get('/pencairan', [Owner\PayoutController::class, 'index'])->name('payouts.index');
    Route::get('/paket', [Owner\PlanController::class, 'index'])->name('plans');
    Route::post('/paket', [Owner\PlanController::class, 'subscribe'])->name('plans.subscribe');
});

// ---------- Admin ----------
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/listing', [Admin\ListingController::class, 'index'])->name('listings.index');
    Route::post('/listing/{listing}/verifikasi', [Admin\ListingController::class, 'verify'])->name('listings.verify');
    Route::post('/listing/{listing}/tolak', [Admin\ListingController::class, 'reject'])->name('listings.reject');
    Route::post('/listing/{listing}/tangguhkan', [Admin\ListingController::class, 'suspend'])->name('listings.suspend');
    Route::post('/listing/{listing}/aktifkan', [Admin\ListingController::class, 'reactivate'])->name('listings.reactivate');

    Route::get('/pengguna', [Admin\UserController::class, 'index'])->name('users.index');
    Route::post('/pengguna/{user}/tangguhkan', [Admin\UserController::class, 'toggleSuspend'])->name('users.suspend');

    Route::get('/pencairan', [Admin\PayoutController::class, 'index'])->name('payouts.index');
    Route::post('/pencairan/{payout}/cairkan', [Admin\PayoutController::class, 'pay'])->name('payouts.pay');

    Route::get('/laporan', [Admin\ReportController::class, 'index'])->name('reports.index');
    Route::put('/laporan/{report}', [Admin\ReportController::class, 'update'])->name('reports.update');

    Route::get('/kampus', [Admin\CampusController::class, 'index'])->name('campuses.index');
    Route::post('/kampus', [Admin\CampusController::class, 'store'])->name('campuses.store');
    Route::put('/kampus/{campus}', [Admin\CampusController::class, 'update'])->name('campuses.update');
    Route::delete('/kampus/{campus}', [Admin\CampusController::class, 'destroy'])->name('campuses.destroy');
});

// Pemicu terjadwal untuk hosting serverless (Vercel Cron). Diamankan dengan CRON_SECRET (dikirim Vercel sebagai Bearer token).
Route::get('/cron/expire-bookings', function (\Illuminate\Http\Request $request) {
    $secret = (string) env('CRON_SECRET');
    abort_unless($secret !== '' && hash_equals('Bearer ' . $secret, (string) $request->header('Authorization')), 403);
    \Illuminate\Support\Facades\Artisan::call('kostkita:expire-bookings');

    return response()->json(['ok' => true, 'output' => trim(\Illuminate\Support\Facades\Artisan::output())]);
})->name('cron.expire');
