<?php

use App\Http\Controllers\Admin\AdminCasteController;
use App\Http\Controllers\Admin\AdminCityController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminPackageController;
use App\Http\Controllers\Admin\AdminQueryController;
use App\Http\Controllers\Admin\AdminReviewController;
use App\Http\Controllers\Admin\AdminServiceController;
use App\Http\Controllers\Admin\AdminSettingController;
use App\Http\Controllers\Admin\AdminSuccessStoryController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Member\ConnectionRequestController;
use App\Http\Controllers\Member\DashboardController;
use App\Http\Controllers\Member\ProfileController;
use App\Http\Controllers\Member\QueryConversationController;
use App\Http\Controllers\Member\ReviewController;
use App\Http\Controllers\Member\SearchController;
use App\Http\Controllers\Member\SuccessStoryController as MemberSuccessStoryController;
use App\Http\Controllers\Member\WishlistController;
use App\Http\Controllers\Public\PackageController;
use App\Http\Controllers\Public\PublicPageController;
use App\Http\Controllers\Public\ServiceController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\SuccessStoryController;
use Illuminate\Support\Facades\Route;

// Public Website (Chunk 1 foundation: Home, About Us)
Route::get('/', [PublicPageController::class, 'home'])->name('home');
Route::get('/about', [PublicPageController::class, 'about'])->name('about');
Route::get('/packages', [PackageController::class, 'index'])->name('packages.index');
Route::get('/packages/{package}/image', [PackageController::class, 'image'])->name('packages.image');
Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
Route::get('/services/{service}/image', [ServiceController::class, 'image'])->name('services.image');
Route::get('/contact', [ContactController::class, 'index'])->name('contact');
Route::get('/success-stories', [SuccessStoryController::class, 'index'])->name('success-stories.index');
Route::get('/success-stories/{story}/photo', [SuccessStoryController::class, 'photo'])->name('success-stories.photo');

// Authentication & Registration
Route::middleware('guest')->group(function (): void {
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])
        ->middleware('throttle:registration')
        ->name('register.store');
    Route::get('/register/confirmation', [RegisterController::class, 'confirmation'])->name('register.confirmation');

    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'authenticate'])
        ->middleware('throttle:login')
        ->name('login.authenticate');

    Route::get('/admin/login', [LoginController::class, 'showAdmin'])->name('admin.login');
    Route::post('/admin/login', [LoginController::class, 'authenticateAdmin'])
        ->middleware('throttle:login')
        ->name('admin.login.authenticate');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:password-reset')
        ->name('password.email');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])
        ->middleware('throttle:password-reset')
        ->name('password.update');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Protected Profile Photo Stream (Policy-checked for owner, Admin, or eligible opposite-gender viewer)
Route::get('/member/profile-photo/{user}', [ProfileController::class, 'servePhoto'])
    ->middleware('auth')
    ->name('member.profile.photo.show');

// Member Dashboard & Profile Area
Route::prefix('member')->name('member.')->middleware(['auth', 'active.member'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/suspended', [DashboardController::class, 'suspended'])->name('suspended');

    Route::get('/search', [SearchController::class, 'index'])->name('search');
    Route::get('/profiles/{user}', [SearchController::class, 'show'])->name('profiles.show');

    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/{user}', [WishlistController::class, 'store'])->name('wishlist.store');
    Route::delete('/wishlist/{user}', [WishlistController::class, 'destroy'])->name('wishlist.destroy');

    Route::get('/requests', [ConnectionRequestController::class, 'index'])->name('requests.index');
    Route::post('/requests/{user}', [ConnectionRequestController::class, 'store'])->name('requests.store');
    Route::post('/requests/{connectionRequest}/accept', [ConnectionRequestController::class, 'accept'])->name('requests.accept');
    Route::post('/requests/{connectionRequest}/reject', [ConnectionRequestController::class, 'reject'])->name('requests.reject');
    Route::post('/requests/{connectionRequest}/cancel', [ConnectionRequestController::class, 'cancel'])->name('requests.cancel');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/photo', [ProfileController::class, 'uploadPhoto'])->name('profile.photo.upload');
    Route::delete('/profile/photo', [ProfileController::class, 'removePhoto'])->name('profile.photo.remove');

    Route::get('/password', [ProfileController::class, 'showChangePassword'])->name('password.edit');
    Route::put('/password', [ProfileController::class, 'updatePassword'])->name('password.update');
    Route::post('/account-deletion', [ProfileController::class, 'requestDeletion'])->name('account.deletion');

    Route::post('/notifications/{notification}/read', [DashboardController::class, 'markNotificationRead'])->name('notifications.read');

    Route::get('/queries', [QueryConversationController::class, 'show'])->name('queries.show');
    Route::post('/queries/reply', [QueryConversationController::class, 'reply'])
        ->middleware('throttle:query')
        ->name('queries.reply');

    Route::post('/profiles/{user}/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::put('/reviews/{review}', [ReviewController::class, 'update'])->name('reviews.update');
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');

    Route::get('/success-stories', [MemberSuccessStoryController::class, 'index'])->name('success-stories.index');
    Route::post('/success-stories', [MemberSuccessStoryController::class, 'store'])->name('success-stories.store');
    Route::put('/success-stories/{story}', [MemberSuccessStoryController::class, 'update'])->name('success-stories.update');
});

// Single Admin Area
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function (): void {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/packages', [AdminPackageController::class, 'index'])->name('packages.index');
    Route::put('/packages/{package}', [AdminPackageController::class, 'update'])->name('packages.update');

    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [AdminUserController::class, 'create'])->name('users.create');
    Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
    Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

    Route::post('/users/{user}/approve', [AdminUserController::class, 'approve'])->name('users.approve');
    Route::post('/users/{user}/reject', [AdminUserController::class, 'reject'])->name('users.reject');
    Route::post('/users/{user}/restore', [AdminUserController::class, 'restore'])->name('users.restore');
    Route::post('/users/{user}/suspend', [AdminUserController::class, 'suspend'])->name('users.suspend');
    Route::post('/users/{user}/reactivate', [AdminUserController::class, 'reactivate'])->name('users.reactivate');
    Route::post('/users/{user}/package-change', [AdminUserController::class, 'changePackage'])->name('users.package-change');
    Route::post('/connections/{connectionRequest}/remove', [AdminUserController::class, 'removeConnection'])->name('connections.remove');
    Route::put('/users/{user}/email', [AdminUserController::class, 'updateEmail'])->name('users.email.update');
    Route::post('/users/{user}/deletion/approve', [AdminUserController::class, 'approveDeletion'])->name('users.deletion.approve');
    Route::post('/users/{user}/deletion/reject', [AdminUserController::class, 'rejectDeletion'])->name('users.deletion.reject');
    Route::delete('/users/{user}/photo', [AdminUserController::class, 'removePhoto'])->name('users.photo.remove');

    Route::get('/cities', [AdminCityController::class, 'index'])->name('cities.index');
    Route::post('/cities', [AdminCityController::class, 'store'])->name('cities.store');
    Route::put('/cities/{city}', [AdminCityController::class, 'update'])->name('cities.update');
    Route::delete('/cities/{city}', [AdminCityController::class, 'destroy'])->name('cities.destroy');

    Route::get('/castes', [AdminCasteController::class, 'index'])->name('castes.index');
    Route::post('/castes', [AdminCasteController::class, 'store'])->name('castes.store');
    Route::put('/castes/{caste}', [AdminCasteController::class, 'update'])->name('castes.update');
    Route::delete('/castes/{caste}', [AdminCasteController::class, 'destroy'])->name('castes.destroy');

    Route::get('/services', [AdminServiceController::class, 'index'])->name('services.index');
    Route::post('/services', [AdminServiceController::class, 'store'])->name('services.store');
    Route::put('/services/{service}', [AdminServiceController::class, 'update'])->name('services.update');
    Route::delete('/services/{service}', [AdminServiceController::class, 'destroy'])->name('services.destroy');

    Route::get('/queries', [AdminQueryController::class, 'index'])->name('queries.index');
    Route::get('/queries/{conversation}', [AdminQueryController::class, 'show'])->name('queries.show');
    Route::post('/queries/{conversation}/reply', [AdminQueryController::class, 'reply'])
        ->middleware('throttle:query')
        ->name('queries.reply');

    Route::get('/reviews', [AdminReviewController::class, 'index'])->name('reviews.index');
    Route::post('/reviews/{review}/remove', [AdminReviewController::class, 'remove'])->name('reviews.remove');

    Route::get('/success-stories', [AdminSuccessStoryController::class, 'index'])->name('success-stories.index');
    Route::post('/success-stories/{story}/publish', [AdminSuccessStoryController::class, 'publish'])->name('success-stories.publish');
    Route::put('/success-stories/{story}', [AdminSuccessStoryController::class, 'update'])->name('success-stories.update');
    Route::post('/success-stories/{story}/reject', [AdminSuccessStoryController::class, 'reject'])->name('success-stories.reject');
    Route::delete('/success-stories/{story}', [AdminSuccessStoryController::class, 'destroy'])->name('success-stories.destroy');

    Route::get('/settings', [AdminSettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [AdminSettingController::class, 'update'])->name('settings.update');
});
