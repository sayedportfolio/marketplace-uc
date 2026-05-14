<?php
/*
 * File name: web.php
 * Last modified: 2022.04.15 at 19:06:55
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2022
 */

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('login/{service}', 'Auth\LoginController@redirectToProvider');
Route::get('login/{service}/callback', 'Auth\LoginController@handleProviderCallback');
Auth::routes();

Route::get('payments/failed', 'PayPalController@index')->name('payments.failed');
Route::get('payments/razorpay/checkout', 'RazorPayController@checkout');
Route::post('payments/razorpay/pay-success/{bookingId}', 'RazorPayController@paySuccess');
Route::get('payments/razorpay', 'RazorPayController@index');

Route::get('payments/stripe/checkout', 'StripeController@checkout');
Route::get('payments/stripe/pay-success/{bookingId}/{paymentMethodId}', 'StripeController@paySuccess');
Route::get('payments/stripe', 'StripeController@index');

Route::get('payments/paymongo/checkout', 'PayMongoController@checkout');
Route::get('payments/paymongo/processing/{bookingId}/{paymentMethodId}', 'PayMongoController@processing');
Route::get('payments/paymongo/success/{bookingId}/{paymentIntentId}', 'PayMongoController@success');
Route::get('payments/paymongo', 'PayMongoController@index');

Route::get('payments/stripe-fpx/checkout', 'StripeFPXController@checkout');
Route::get('payments/stripe-fpx/pay-success/{bookingId}', 'StripeFPXController@paySuccess');
Route::get('payments/stripe-fpx', 'StripeFPXController@index');

Route::get('payments/flutterwave/checkout', 'FlutterWaveController@checkout');
Route::get('payments/flutterwave/pay-success/{bookingId}/{transactionId}', 'FlutterWaveController@paySuccess');
Route::get('payments/flutterwave', 'FlutterWaveController@index');

Route::get('payments/paystack/checkout', 'PayStackController@checkout');
Route::get('payments/paystack/pay-success/{bookingId}/{reference}', 'PayStackController@paySuccess');
Route::get('payments/paystack', 'PayStackController@index');

Route::get('payments/paypal/express-checkout', 'PayPalController@getExpressCheckout')->name('paypal.express-checkout');
Route::get('payments/paypal/express-checkout-success', 'PayPalController@getExpressCheckoutSuccess');
Route::get('payments/paypal', 'PayPalController@index')->name('paypal.index');

Route::get('firebase/sw-js', 'AppSettingController@initFirebase');


Route::get('storage/app/public/{id}/{conversion}/{filename?}', 'UploadController@storage');
Route::middleware('auth')->group(function () {
    Route::get('logs', '\Rap2hpoutre\LaravelLogViewer\LogViewerController@index');
    Route::get('/', 'DashboardController@index')->name('dashboard');

    Route::post('uploads/store', 'UploadController@store')->name('medias.create');
    Route::get('users/profile', 'UserController@profile')->name('users.profile');
    Route::post('users/remove-media', 'UserController@removeMedia');
    Route::resource('users', 'UserController');
    Route::get('dashboard', 'DashboardController@index')->name('dashboard');

    Route::group(['middleware' => ['permission:medias']], function () {
        Route::get('uploads/all/{collection?}', 'UploadController@all');
        Route::get('uploads/collectionsNames', 'UploadController@collectionsNames');
        Route::post('uploads/clear', 'UploadController@clear')->name('medias.delete');
        Route::get('medias', 'UploadController@index')->name('medias');
        Route::get('uploads/clear-all', 'UploadController@clearAll');
    });

    Route::group(['middleware' => ['permission:permissions.index']], function () {
        Route::get('permissions/role-has-permission', 'PermissionController@roleHasPermission');
        Route::get('permissions/refresh-permissions', 'PermissionController@refreshPermissions');
    });
    Route::group(['middleware' => ['permission:permissions.index']], function () {
        Route::post('permissions/give-permission-to-role', 'PermissionController@givePermissionToRole');
        Route::post('permissions/revoke-permission-to-role', 'PermissionController@revokePermissionToRole');
    });

    Route::get('modules', 'ModuleController@index')->name('modules.index');
    Route::put('modules/{id}', 'ModuleController@enable')->name('modules.enable');
    Route::post('modules/{id}/install', 'ModuleController@install')->name('modules.install');
    Route::post('modules/{id}/update', 'ModuleController@update')->name('modules.update');

    Route::group(['middleware' => ['permission:app-settings']], function () {
        Route::prefix('settings')->group(function () {
            Route::resource('permissions', 'PermissionController');
            Route::resource('roles', 'RoleController');
            Route::resource('customFields', 'CustomFieldController');
            Route::resource('currencies', 'CurrencyController');
            Route::resource('taxes', 'TaxController');
            Route::get('users/login-as-user/{id}', 'UserController@loginAsUser')->name('users.login-as-user');
            Route::patch('update', 'AppSettingController@update');
            Route::patch('updateLanguage', 'AppSettingController@updateLanguage');
            Route::patch('translate', 'AppSettingController@translate');
            Route::get('sync-translation', 'AppSettingController@syncTranslation');
            Route::get('clear-cache', 'AppSettingController@clearCache');
            Route::get('check-update', 'AppSettingController@checkForUpdates');
            // Provider Management Settings
            Route::get('providers/resubmission', function () {
                return view('settings.providers.resubmission');
            })->name('settings.providers.resubmission');
            Route::patch('providers/resubmission/update', 'AppSettingController@update');
            // disable special character and number in route params
            Route::get('/{type?}/{tab?}', 'AppSettingController@index')
                ->where('type', '[A-Za-z]*')->where('tab', '[A-Za-z]*')->name('app-settings');
        });
    });

    Route::resource('eProviderTypes', 'EProviderTypeController')->except([
        'show'
    ]);
    Route::post('eProviders/remove-media', 'EProviderController@removeMedia');

    // Provider Verification Routes - specific named routes MUST be before {id} wildcard
    Route::get('eProviders/pending', 'EProviderController@pendingProviders')->name('eProviders.pending');
    Route::get('eProviders/rejected', 'EProviderController@rejectedProviders')->name('eProviders.rejected');
    Route::get('eProviders/list', 'EProviderController@index')->name('eProviders.list');
    Route::get('eProviders/verified', 'EProviderController@verifiedProviders')->name('eProviders.verified');
    Route::get('eProviders/{id}/details', 'EProviderController@getProviderDetails')->name('eProviders.details');

    // Resource routes (includes GET eProviders/create) - MUST be before {id} wildcard
    Route::resource('eProviders', 'EProviderController')->except([
        'show'
    ]);

    // Dynamic {id} wildcard - MUST be last to avoid catching /create, /pending etc.
    Route::get('eProviders/{id}', 'EProviderController@show')->name('eProviders.show');

    // Provider Management Routes (Milestone 2 - Task 21)

    // Provider Approval/Rejection API-style routes (called via AJAX from web interface)
    Route::post('api/admin/providers/{id}/approve', 'API\ProviderVerificationController@approve');
    Route::post('api/admin/providers/{id}/reject', 'API\ProviderVerificationController@reject');
    Route::post('api/admin/providers/bulk-approve', 'API\ProviderVerificationController@bulkApprove');
    Route::post('api/admin/providers/bulk-reject', 'API\ProviderVerificationController@bulkReject');
    Route::post('api/admin/providers/{id}/suspend', 'API\ProviderVerificationController@suspend');
    Route::post('api/admin/providers/{id}/reactivate', 'API\ProviderVerificationController@reactivate');
    Route::get('api/admin/providers/{id}/rejection-history', 'API\ProviderVerificationController@rejectionHistory');
    Route::post('api/admin/providers/{id}/request-reverification', 'API\ProviderVerificationController@requestReVerification');
    Route::post('api/admin/providers/{id}/allow-resubmission', 'API\ProviderVerificationController@allowResubmission');

    Route::resource('addresses', 'AddressController')->except([
        'show'
    ]);

    // Geography Master Routes (EXT-11)
    Route::resource('states', 'StateController')->except(['show']);
    Route::resource('districts', 'DistrictController')->except(['show']);
    Route::resource('cities', 'CityController')->except(['show']);

    Route::resource('awards', 'AwardController');
    Route::resource('experiences', 'ExperienceController');

    Route::resource('availabilityHours', 'AvailabilityHourController')->except([
        'show'
    ]);
    Route::post('eServices/remove-media', 'EServiceController@removeMedia');

    // Service Wizard Question Management Routes (Milestone 2 - Requirements 4.1, 4.9)
    Route::get('eServices/{id}/questions', 'EServiceController@questions')->name('eServices.questions')->middleware('permission:eServices.edit');
    Route::get('eServices/{id}/questions/preview', 'EServiceController@previewQuestions')->name('eServices.questions.preview'); // No permission needed - just a preview
    Route::post('eServices/{id}/questions', 'EServiceController@storeQuestion')->name('eServices.questions.store')->middleware('permission:eServices.edit');
    Route::put('eServices/{serviceId}/questions/{questionId}', 'EServiceController@updateQuestion')->name('eServices.questions.update')->middleware('permission:eServices.edit');
    Route::delete('eServices/{serviceId}/questions/{questionId}', 'EServiceController@destroyQuestion')->name('eServices.questions.destroy')->middleware('permission:eServices.edit');
    Route::post('eServices/{id}/questions/reorder', 'EServiceController@reorderQuestions')->name('eServices.questions.reorder')->middleware('permission:eServices.edit');
    Route::post('eServices/{id}/questions/bulk', 'EServiceController@bulkActionQuestions')->name('eServices.questions.bulk')->middleware('permission:eServices.edit');

    Route::resource('eServices', 'EServiceController')->except([
        'show'
    ]);
    Route::resource('faqCategories', 'FaqCategoryController')->except([
        'show'
    ]);
    Route::post('categories/remove-media', 'CategoryController@removeMedia');
    Route::post('categories/reorder', 'CategoryController@reorder')->name('categories.reorder');
    Route::resource('categories', 'CategoryController')->except([
        'show'
    ]);

    // Pincode routes (Milestone 2 - Requirements 10.1-10.14)
    Route::get('pincodes/import', 'PincodeController@importForm')->name('pincodes.import');
    Route::post('pincodes/import', 'PincodeController@import')->name('pincodes.import.process');
    Route::get('pincodes/sample', 'PincodeController@downloadSample')->name('pincodes.sample');
    Route::get('pincodes/coverage', 'PincodeController@coverageReport')->name('pincodes.coverage');
    Route::get('pincodes/coverage/export/excel', 'PincodeController@exportExcel')->name('pincodes.coverage.export.excel');
    Route::get('pincodes/coverage/export/pdf', 'PincodeController@exportPdf')->name('pincodes.coverage.export.pdf');
    Route::get('pincodes/{id}/toggle', 'PincodeController@toggleStatus')->name('pincodes.toggle');
    Route::resource('pincodes', 'PincodeController');

    // Document routes (Milestone 2 - Requirements 14.3, 14.7, 14.10)
    Route::get('documents/{id}/download', 'DocumentController@download')->name('admin.documents.download');
    Route::get('documents/{id}/view', 'DocumentController@view')->name('admin.documents.view');



    Route::resource('bookingStatuses', 'BookingStatusController')->except([
        'show',
    ]);
    Route::post('galleries/remove-media', 'GalleryController@removeMedia');
    Route::resource('galleries', 'GalleryController')->except([
        'show'
    ]);


    Route::resource('eServiceReviews', 'EServiceReviewController')->except([
        'show'
    ]);
    Route::resource('payments', 'PaymentController')->except([
        'create',
        'store',
        'edit',
        'update',
        'destroy'
    ]);
    Route::post('paymentMethods/remove-media', 'PaymentMethodController@removeMedia');
    Route::resource('paymentMethods', 'PaymentMethodController')->except([
        'show'
    ]);
    Route::resource('paymentStatuses', 'PaymentStatusController')->except([
        'show'
    ]);
    Route::resource('faqs', 'FaqController')->except([
        'show'
    ]);
    Route::resource('favorites', 'FavoriteController')->except([
        'show'
    ]);
    Route::resource('notifications', 'NotificationController')->except([
        'create',
        'store',
        'update',
        'edit',
    ]);
    Route::resource('bookings', 'BookingController');

    Route::resource('earnings', 'EarningController')->except([
        'show',
        'edit',
        'update'
    ]);

    Route::get('eProviderPayouts/create/{id}', 'EProviderPayoutController@create')->name('eProviderPayouts.create');
    Route::resource('eProviderPayouts', 'EProviderPayoutController')->except([
        'show',
        'edit',
        'update',
        'create'
    ]);
    // Option and Option Group routes commented out - not part of Milestone 2
    // These features are replaced by Service Questions with dynamic options
    // Route::resource('optionGroups', 'OptionGroupController')->except([
    //     'show'
    // ]);
    // Route::post('options/remove-media', 'OptionController@removeMedia');
    // Route::resource('options', 'OptionController')->except([
    //     'show'
    // ]);
    Route::resource('coupons', 'CouponController')->except([
        'show'
    ]);
    Route::post('slides/remove-media', 'SlideController@removeMedia');
    Route::resource('slides', 'SlideController');
    Route::resource('customPages', 'CustomPageController');

    Route::resource('wallets', 'WalletController')->except([
        'show'
    ]);
    Route::resource('walletTransactions', 'WalletTransactionController')->except([
        'show',
        'edit',
        'update',
        'destroy'
    ]);


    // Service Questions Management
    // Per Milestone 02 Task 10.3: Service questions are managed via EServiceController@questions
    // Access: E Services → Configure Questions button
    // No standalone routes needed - all functionality in EServiceController

    // Milestone Management Routes
    require __DIR__ . '/milestone.php';
});
