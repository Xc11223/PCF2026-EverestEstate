<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminManagementController;
use App\Http\Controllers\AgentPropertyController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\InvestmentController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\PropertyTourController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : view('entry');
})->name('entry');
Route::get('/discover', [MarketplaceController::class, 'home'])->name('home');
Route::get('/properties', [MarketplaceController::class, 'properties'])->name('properties.index');
Route::get('/properties/compare', [MarketplaceController::class, 'compare'])->name('properties.compare');
Route::get('/properties/{property:slug}', [MarketplaceController::class, 'show'])->name('properties.show');
Route::get('/deals', [MarketplaceController::class, 'deals'])->name('deals.index');
Route::get('/architecture', [MarketplaceController::class, 'architecture'])->name('architecture.index');
Route::get('/intelligence', [InvestmentController::class, 'index'])->name('investment.index');
Route::post('/newsletter', [MarketplaceController::class, 'subscribe'])->name('newsletter.subscribe');
Route::post('/properties/{property:slug}/inquiries', [InquiryController::class, 'store'])->name('properties.inquiries.store');
Route::post('/chatbot/message', [ChatbotController::class, 'chat'])
    ->middleware('throttle:30,1')
    ->name('chatbot.message');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
    Route::get('/forgot-password', [AuthController::class, 'passwordRequestForm'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendPasswordResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'resetPasswordForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/properties/{property:slug}/favorite', [MarketplaceController::class, 'toggleFavorite'])->name('properties.favorite');
    Route::post('/properties/{property:slug}/compare', [MarketplaceController::class, 'toggleComparison'])->name('properties.toggle-compare');
    Route::delete('/properties/compare/{property:slug}', [MarketplaceController::class, 'removeComparison'])->name('properties.remove-compare');
    Route::delete('/properties/compare', [MarketplaceController::class, 'clearComparison'])->name('properties.clear-compare');
    Route::post('/properties/{property:slug}/viewings', [MarketplaceController::class, 'requestViewing'])->name('properties.viewings.store');
    Route::post('/deals/{deal}/save', [DashboardController::class, 'saveDeal'])->name('deals.save');
    Route::get('/account/settings', [AccountController::class, 'edit'])->name('account.settings');
    Route::put('/account/settings', [AccountController::class, 'update'])->name('account.settings.update');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.password.update');

    Route::get('/my-estate', [DashboardController::class, 'client'])->middleware('role:client')->name('client.dashboard');
    Route::post('/my-estate/portfolio/{property}', [DashboardController::class, 'addPortfolioProperty'])->middleware('role:client')->name('portfolio.properties.store');
    Route::delete('/my-estate/portfolio/{property}', [DashboardController::class, 'removePortfolioProperty'])->middleware('role:client')->name('portfolio.properties.destroy');
    Route::delete('/my-estate/viewings/{viewing}', [DashboardController::class, 'cancelViewing'])->middleware('role:client')->name('viewings.destroy');

    Route::prefix('agent')->name('agent.')->middleware('role:agent')->group(function () {
        Route::get('/', [DashboardController::class, 'agent'])->name('dashboard');
        Route::get('/properties/create', [AgentPropertyController::class, 'create'])->name('properties.create');
        Route::post('/properties', [AgentPropertyController::class, 'store'])->name('properties.store');
        Route::get('/properties/{property}/edit', [AgentPropertyController::class, 'edit'])->name('properties.edit');
        Route::put('/properties/{property}', [AgentPropertyController::class, 'update'])->name('properties.update');
        Route::delete('/properties/{property}', [AgentPropertyController::class, 'destroy'])->name('properties.destroy');
        Route::put('/properties/{property}/tour', [PropertyTourController::class, 'update'])->name('properties.tour.update');
        Route::delete('/properties/{property}/tour/scenes/{scene}', [PropertyTourController::class, 'destroyScene'])->name('properties.tour.scene.destroy');
        Route::patch('/viewings/{viewing}', [DashboardController::class, 'updateViewing'])->name('viewings.update');
        Route::patch('/inquiries/{inquiry}', [DashboardController::class, 'markInquiryRead'])->name('inquiries.update');
    });

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::patch('/properties/{property}', [AdminManagementController::class, 'updateProperty'])->name('properties.update');
        Route::patch('/properties/{property}/premium', [AdminManagementController::class, 'updatePremiumFeatures'])->name('properties.premium.update');
        Route::delete('/properties/{property}', [AdminManagementController::class, 'deleteProperty'])->name('properties.destroy');
        Route::patch('/users/{user}', [AdminManagementController::class, 'updateUser'])->name('users.update');
        Route::patch('/viewings/{viewing}', [DashboardController::class, 'updateViewing'])->name('viewings.update');
        Route::patch('/inquiries/{inquiry}', [DashboardController::class, 'markInquiryRead'])->name('inquiries.update');
        Route::post('/deals', [AdminManagementController::class, 'storeDeal'])->name('deals.store');
        Route::patch('/deals/{deal}', [AdminManagementController::class, 'updateDeal'])->name('deals.update');
        Route::delete('/deals/{deal}', [AdminManagementController::class, 'deleteDeal'])->name('deals.destroy');
        Route::post('/categories', [AdminManagementController::class, 'storeCategory'])->name('categories.store');
        Route::patch('/categories/{category}', [AdminManagementController::class, 'updateCategory'])->name('categories.update');
        Route::delete('/categories/{category}', [AdminManagementController::class, 'deleteCategory'])->name('categories.destroy');
        Route::post('/locations', [AdminManagementController::class, 'storeLocation'])->name('locations.store');
        Route::patch('/locations/{location}', [AdminManagementController::class, 'updateLocation'])->name('locations.update');
        Route::delete('/locations/{location}', [AdminManagementController::class, 'deleteLocation'])->name('locations.destroy');
        Route::post('/stories', [AdminManagementController::class, 'storeStory'])->name('stories.store');
        Route::patch('/stories/{story}', [AdminManagementController::class, 'updateStory'])->name('stories.update');
        Route::delete('/stories/{story}', [AdminManagementController::class, 'deleteStory'])->name('stories.destroy');
    });
});
