<?php
/*
 * File name: api.php
 * Last modified: 2026.03.13
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2022
 */

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

// ============================================================================
// PUBLIC ROUTES (No Authentication Required)
// ============================================================================

// Authentication
Route::post('login', 'API\UserAPIController@login');
Route::post('provider/login', 'API\UserAPIController@login');
Route::post('send_reset_link_email', 'API\UserAPIController@sendResetLinkEmail');
Route::get('logout', 'API\UserAPIController@logout');

// Customer Registration Flow - Multi-step registration with email and phone OTP verification
Route::prefix('auth/register')->group(function () {
    Route::post('start', 'API\UserAPIController@startRegistration');
    Route::post('verify-email-otp', 'API\UserAPIController@verifyEmailOtp');
    Route::post('submit-phone', 'API\UserAPIController@submitPhone');
    Route::post('verify-phone-otp', 'API\UserAPIController@verifyPhoneOtp');
    Route::post('resend-otp', 'API\UserAPIController@resendOtp');
});

// Vendor Registration Flow
Route::prefix('provider/register')->group(function () {
    Route::post('createAccountRequest', 'API\EProvider\UserAPIController@startRegistration');
    Route::post('verifyEmailOtp', 'API\EProvider\UserAPIController@verifyEmailOtp');
    Route::post('submit-phone', 'API\EProvider\UserAPIController@submitPhone');
    Route::post('verify-phone-otp', 'API\EProvider\UserAPIController@verifyPhoneOtp');
    Route::post('resend-otp', 'API\EProvider\UserAPIController@resendOtp');
});

// Public Settings & Translations
Route::get('settings', 'API\UserAPIController@settings');
Route::get('translations', 'API\TranslationAPIController@translations');
Route::get('supported_locales', 'API\TranslationAPIController@supportedLocales');
Route::get('modules', 'API\ModuleAPIController@index');

// Geography Master API (EXT-11)
Route::get('states', 'API\GeographyController@getStates');
Route::get('districts/{stateId}', 'API\GeographyController@getDistricts');
Route::get('cities/{districtId}', 'API\GeographyController@getCities');
Route::get('cities', 'API\GeographyController@getAllCities');

// Geography API Routes (EXT-11 - Geography Master)
Route::get('geography/states', 'API\GeographyAPIController@getStates');
Route::get('geography/states/{stateId}/districts', 'API\GeographyAPIController@getDistricts');
Route::get('geography/states/{stateId}/all-districts', 'API\GeographyAPIController@getAllDistricts');
Route::get('geography/districts/{districtId}/cities', 'API\GeographyAPIController@getCities');
Route::get('geography/all', 'API\GeographyAPIController@getAll');
Route::get('geography/cities/search', 'API\GeographyAPIController@searchCities');

// Public Category & Service Routes
Route::resource('categories', 'API\CategoryAPIController')->only(['index', 'show']);
Route::resource('e_services', 'API\EServiceAPIController')->only(['index', 'show']);
Route::resource('galleries', 'API\GalleryAPIController')->only(['index', 'show']);
Route::get('e_service_reviews/{id}', 'API\EServiceReviewAPIController@show');
Route::get('e_service_reviews', 'API\EServiceReviewAPIController@index');

// Public Provider Routes
Route::resource('e_providers', 'API\EProviderAPIController')->only(['index', 'show']);
Route::resource('availability_hours', 'API\AvailabilityHourAPIController')->only(['index', 'show']);
Route::resource('awards', 'API\AwardAPIController')->only(['index', 'show']);
Route::resource('experiences', 'API\ExperienceAPIController')->only(['index', 'show']);

// Public FAQ & Pages
Route::resource('faq_categories', 'API\FaqCategoryAPIController')->only(['index', 'show']);
Route::resource('faqs', 'API\FaqAPIController')->only(['index', 'show']);
Route::resource('custom_pages', 'API\CustomPageAPIController')->only(['index', 'show']);

// Public Currency & Slides
Route::resource('currencies', 'API\CurrencyAPIController')->only(['index', 'show']);
Route::resource('slides', 'API\SlideAPIController')->only(['index']);
Route::resource('booking_statuses', 'API\BookingStatusAPIController')->only(['index']);

// Service Questions & Wizard
Route::resource('service_questions', 'API\ServiceQuestionAPIController')->only(['index', 'show']);
Route::get('services/{serviceId}/questions', 'API\ServiceQuestionAPIController@getByService');
Route::post('service_questions/{id}/toggle-status', 'API\ServiceQuestionAPIController@toggleStatus');

// Search Route (Milestone 2 - Requirements 7.1, 7.9)
// Rate limit: 60 requests per minute (Requirement 27.6)
Route::get('search', 'API\SearchController@search')->middleware('throttle:60,1');

// Service Attribute Routes (Milestone 2 - Requirements 4.1, 4.9)
Route::get('services/{serviceId}/attributes', 'API\ServiceAttributeController@index');

// Service Wizard Routes
Route::get('services/{serviceId}/wizard/questions', 'API\ServiceWizardAPIController@getQuestions');

// Price Calculation Routes (Milestone 2 - BRD Section 6.4.9, 6.4.9.1, 8.2.7.1)
Route::post('bookings/calculate-price', 'API\PriceCalculationAPIController@calculatePrice');
Route::post('bookings/price-breakdown', 'API\PriceCalculationAPIController@getPriceBreakdown');

// Provider Listing with Filters Route (Milestone 2 - Requirements 9.1, 9.2, 9.3, 9.4)
// Rate limit: 30 requests per minute (Requirement 27.6)
Route::post('services/{serviceId}/providers', 'API\ProviderListingController@listProviders')->middleware('throttle:30,1');

// Public Pincode Routes (for customer pincode validation and search)
Route::get('pincodes', 'API\PincodeAPIController@index');
Route::get('pincodes/{id}', 'API\PincodeAPIController@show');

// Dev-only routes (EXT-5) - Only accessible in local/development environment
Route::prefix('dev')->middleware('dev.only')->group(function () {
    Route::delete('providers/{id}', 'API\DevController@deleteProvider');
    Route::delete('users/{id}', 'API\DevController@deleteUser');
    Route::delete('services/{id}', 'API\DevController@deleteService');
    Route::delete('bookings/{id}', 'API\DevController@deleteBooking');
});

// Persona Webhook - must be public (Persona server has no auth token)
Route::post('/webhooks/persona', 'API\EProvider\PersonaWebhookAPIController@handle');

// ============================================================================
// AUTHENTICATED ROUTES (Authentication Required)
// ============================================================================

Route::middleware('auth:api')->group(function () {

    // User Routes
    Route::get('user', 'API\UserAPIController@user');
    Route::put('user', 'API\UserAPIController@updateProfile');
    Route::put('user/password', 'API\UserAPIController@changePassword');
    Route::delete('users', 'API\UserAPIController@destroy');
    Route::post('users/{user}', 'API\UserAPIController@update');

    // Authenticated provider "me" routes
    Route::get('e_providers/me', 'API\EProviderAPIController@showMe');
    Route::put('e_providers/me', 'API\EProviderAPIController@updateMe');
    Route::post('e_providers/me/image', 'API\EProviderAPIController@uploadImage');

    // Upload Routes
    Route::post('uploads/store', 'API\UploadAPIController@store');
    Route::post('uploads/clear', 'API\UploadAPIController@clear');

    // Address Routes
    Route::resource('addresses', 'API\AddressAPIController');

    // Favorite Routes
    Route::resource('favorites', 'API\FavoriteAPIController');

    // Notification Routes
    Route::get('notifications/count', 'API\NotificationAPIController@count');
    Route::resource('notifications', 'API\NotificationAPIController');

    // Booking Routes
    Route::resource('bookings', 'API\BookingAPIController');
    Route::post('services/{serviceId}/wizard/submit', 'API\ServiceWizardAPIController@submitAnswers');
    Route::get('bookings/{bookingId}/wizard', 'API\ServiceWizardAPIController@getBookingDetails');
    Route::put('bookings/{bookingId}/wizard/answers', 'API\ServiceWizardAPIController@updateAnswers');

    // Review Routes
    Route::post('e_service_reviews', 'API\EServiceReviewAPIController@store')->name('e_service_reviews.store');
    Route::post('e_service_reviews/{id}/reply', 'API\EServiceReviewAPIController@reply');

    // Payment Routes
    Route::get('payments/byMonth', 'API\PaymentAPIController@byMonth')->name('payments.byMonth');
    Route::post('payments/wallets/{id}', 'API\PaymentAPIController@wallets')->name('payments.wallets');
    Route::post('payments/cash', 'API\PaymentAPIController@cash')->name('payments.cash');
    Route::put('payments/{id}', 'API\PaymentAPIController@update')->name('payments.update');
    Route::resource('payment_methods', 'API\PaymentMethodAPIController')->only(['index']);

    // Coupon Routes
    Route::resource('coupons', 'API\CouponAPIController')->except(['show']);

    // Wallet Routes
    Route::resource('wallets', 'API\WalletAPIController')->except(['show', 'create', 'edit']);
    Route::get('wallet_transactions', 'API\WalletTransactionAPIController@index')->name('wallet_transactions.index');

    // Earning Routes
    Route::resource('earnings', 'API\EarningAPIController');

    // Payout Routes
    Route::resource('e_provider_payouts', 'API\EProviderPayoutAPIController');

    // ========================================================================
    // PROVIDER-ONLY ROUTES (Role: provider)
    // ========================================================================

    Route::group(['middleware' => ['role:provider']], function () {

        // Provider Dashboard
        Route::get('provider/dashboard', 'API\DashboardAPIController@provider');

        // Vendor Onboarding Routes - Milestone 2 (Requirements 2.1, 2.2, 2.3, 2.4)
        Route::get('provider/getAvailableWorkLocation', 'API\EProvider\VendorOnboardingController@getAvailableCities');
        Route::post('provider/submitWorkLocation', 'API\EProvider\VendorOnboardingController@submitCity');
        Route::get('provider/getAvailableSkills', 'API\EProvider\VendorOnboardingController@getAvailableServices');
        Route::get('provider/getSkillDetails/{skillId}', 'API\EProvider\VendorOnboardingController@getSkillDetails');
        Route::post('provider/saveSelectedSkills', 'API\EProvider\VendorOnboardingController@saveSelectedServices');

        // Provider Indentity Verification using Persona
        Route::post('/provider/verification/start', 'API\EProvider\ProviderVerificationAPIController@create');
        Route::post('/provider/verification/status', 'API\EProvider\ProviderVerificationAPIController@status');

        // Provider Profile Routes
        Route::get('provider/user', 'API\EProvider\UserAPIController@user');
        Route::get('provider/e_providers', 'API\EProviderAPIController@index');
        Route::get('provider/e_services', 'API\EProvider\EServiceAPIController@index');
        Route::get('provider/e_provider_types', 'API\EProviderTypeAPIController@index');
        Route::get('provider/employees', 'API\EProvider\UserAPIController@employees');

        // Provider Availability & Awards & Experiences
        Route::resource('provider/availability_hours', 'API\AvailabilityHourAPIController')->only(['store', 'update', 'destroy']);
        Route::resource('provider/awards', 'API\AwardAPIController')->only(['store', 'update', 'destroy']);
        Route::resource('provider/experiences', 'API\ExperienceAPIController')->only(['store', 'update', 'destroy']);

        // Provider Tax Routes
        Route::get('provider/taxes', 'API\EProvider\TaxAPIController@index');

        // Onboarding Routes (Provider Workflow v1.2 - 8 Steps)
        Route::post('provider/profile-photo', 'API\ProviderOnboardingController@uploadProfilePhoto');
        Route::get('provider/profile-photo', 'API\ProviderOnboardingController@getProfilePhoto');
        Route::delete('provider/profile-photo', 'API\ProviderOnboardingController@deleteProfilePhoto');
        Route::put('provider/personal-info', 'API\ProviderOnboardingController@updatePersonalInfo');
        Route::put('provider/tax-banking', 'API\ProviderOnboardingController@updateTaxBanking');
        Route::post('provider/categories', 'API\ProviderOnboardingController@updateCategories');
        Route::put('provider/categories', 'API\ProviderOnboardingController@updateCategories');
        Route::get('provider/categories', 'API\ProviderOnboardingController@getCategories');
        Route::post('provider/onboarding/submit', 'API\ProviderOnboardingController@submitOnboarding');
        Route::get('provider/onboarding/status', 'API\ProviderOnboardingController@getOnboardingStatus');
        Route::get('provider/onboarding/progress', 'API\ProviderOnboardingController@getOnboardingProgress');
        Route::get('provider/verification-status', 'API\ProviderOnboardingController@getVerificationStatus');



        // Resubmission Routes (EXT-3)
        Route::get('provider/resubmission-status', 'API\ProviderOnboardingController@getResubmissionStatus');
        Route::post('provider/resubmit-application', 'API\ProviderOnboardingController@resubmitApplication');

        // Re-verification Routes (EXT-6)
        Route::post('provider/submit-reverification', 'API\ProviderOnboardingController@submitReVerification');

        // Document Upload (Step 6)
        Route::post('provider/documents', 'API\DocumentController@upload')->middleware('throttle:10,1');
        Route::delete('provider/documents/{id}', 'API\DocumentController@destroy');
        Route::get('provider/documents', 'API\DocumentController@index');

        // Provider Service Pincode Selection Routes (Step 5 - Requirements 15.4, 15.5, 15.6)
        Route::put('provider/service-pincodes', 'API\ProviderPincodeController@updateServicePincodes');
        Route::get('provider/service-pincodes', 'API\ProviderPincodeController@getServicePincodes');

        // Provider E-Provider Routes
        Route::resource('provider/e_providers', 'API\EProviderAPIController')->only(['store', 'update', 'destroy']);
    });
});
