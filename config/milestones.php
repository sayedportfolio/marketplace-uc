<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Milestone Management Configuration
    |--------------------------------------------------------------------------
    |
    | This configuration defines the milestone-based delivery system for
    | HandyKea marketplace. It controls which features are available
    | in each milestone build and manages progressive feature rollout.
    |
    */

    'enabled' => env('MILESTONE_MODE', true),
    'current_milestone' => env('CURRENT_MILESTONE', 3),
    'max_milestone' => 6,

    /*
    |--------------------------------------------------------------------------
    | Milestone Definitions
    |--------------------------------------------------------------------------
    */

    'milestones' => [
        1 => [
            'name' => 'Core Foundations',
            'description' => 'Backend setup, authentication, and basic application shells',
            'version' => '1.0.0',
            'start_week' => 1,
            'end_week' => 4,
            'status' => 'completed',
            'dependencies' => [],
            'features' => [
                'auth-system',
                'customer-registration-flow',
                'user-management',
                'basic-navigation',
                'database-foundation',
                'api-foundation'
            ]
        ],

        2 => [
            'name' => 'Service Discovery & Vendor Onboarding',
            'description' => 'Categories, service browsing, and vendor registration',
            'version' => '2.0.0',
            'start_week' => 5,
            'end_week' => 8,
            'status' => 'completed',
            'dependencies' => [1],
            'features' => [
                'service-categories',
                'service-discovery',
                'vendor-registration',
                'vendor-verification',
                'admin-category-management',
                'search-functionality'
            ]
        ],

        3 => [
            'name' => 'Booking & Scheduling',
            'description' => 'Booking flow, scheduling, and status management',
            'version' => '3.0.0',
            'start_week' => 9,
            'end_week' => 12,
            'status' => 'active',
            'dependencies' => [1, 2],
            'features' => [
                'service-wizard',
                'booking-system',
                'scheduling-system',
                'provider-matching',
                'booking-status-management',
                'address-management'
            ]
        ],

        4 => [
            'name' => 'Payments & Financial Oversight',
            'description' => 'Payment gateway, earnings, and financial monitoring',
            'version' => '4.0.0',
            'start_week' => 13,
            'end_week' => 16,
            'status' => 'pending',
            'dependencies' => [1, 2, 3],
            'features' => [
                'payment-gateway-integration',
                'escrow-system',
                'vendor-earnings',
                'refund-system',
                'financial-reporting',
                'invoice-generation'
            ]
        ],

        5 => [
            'name' => 'Engagement, Support & Quality Controls',
            'description' => 'Notifications, reviews, FAQ, and metrics',
            'version' => '5.0.0',
            'start_week' => 17,
            'end_week' => 20,
            'status' => 'pending',
            'dependencies' => [1, 2, 3, 4],
            'features' => [
                'push-notifications',
                'rating-review-system',
                'faq-help-system',
                'basic-analytics',
                'support-integration',
                'content-management'
            ]
        ],

        6 => [
            'name' => 'Final Hardening & Launch',
            'description' => 'Testing, security, optimization, and go-live',
            'version' => '6.0.0',
            'start_week' => 21,
            'end_week' => 24,
            'status' => 'pending',
            'dependencies' => [1, 2, 3, 4, 5],
            'features' => [
                'security-hardening',
                'performance-optimization',
                'integration-testing',
                'deployment-automation',
                'monitoring-setup',
                'launch-preparation'
            ]
        ]
    ],

    /*
    |--------------------------------------------------------------------------
    | Feature Registry
    |--------------------------------------------------------------------------
    */

    'features' => [
        'auth-system' => [
            'name' => 'Authentication System',
            'description' => 'User authentication and session management',
            'type' => 'core',
            'category' => 'authentication',
            'milestones' => [1],
            'dependencies' => [],
            'components' => [
                'controllers' => ['AuthController', 'UserController'],
                'models' => ['User'],
                'middleware' => ['AuthMiddleware', 'JWTMiddleware'],
                'routes' => ['auth.php', 'api/auth'],
                'migrations' => ['create_users_table'],
                'views' => [
                    'admin' => ['auth/*'],
                    'customer-app' => ['screens/auth/*', 'services/AuthService'],
                    'vendor-app' => ['screens/auth/*', 'services/AuthService']
                ]
            ],
            'api_endpoints' => [
                'POST /api/auth/login',
                'POST /api/auth/register',
                'POST /api/auth/logout',
                'GET /api/auth/user'
            ]
        ],

        'customer-registration-flow' => [
            'name' => 'Customer Registration Flow',
            'description' => '4-step customer registration with email and phone OTP verification',
            'type' => 'core',
            'category' => 'authentication',
            'milestones' => [1],
            'dependencies' => ['auth-system'],
            'components' => [
                'controllers' => ['UserAPIController'],
                'models' => ['RegistrationSession', 'User'],
                'services' => ['RegistrationService', 'OTPService'],
                'routes' => ['api/auth/register'],
                'migrations' => ['create_registration_sessions_table', 'add_registration_fields_to_users_table'],
                'views' => [
                    'customer-app' => ['screens/auth/registration/*']
                ]
            ],
            'api_endpoints' => [
                'POST /api/auth/register/start',
                'POST /api/auth/register/verify-email-otp',
                'POST /api/auth/register/submit-phone',
                'POST /api/auth/register/verify-phone-otp',
                'POST /api/auth/register/resend-otp'
            ]
        ],

        'user-management' => [
            'name' => 'User Management',
            'description' => 'User profiles and account management',
            'type' => 'core',
            'category' => 'user',
            'milestones' => [1],
            'dependencies' => ['auth-system'],
            'components' => [
                'controllers' => ['UserController', 'ProfileController'],
                'models' => ['User'],
                'routes' => ['api/users'],
                'migrations' => [],
                'views' => [
                    'admin' => ['users/*'],
                    'customer-app' => ['screens/profile/*'],
                    'vendor-app' => ['screens/profile/*']
                ]
            ],
            'api_endpoints' => [
                'GET /api/users/profile',
                'PUT /api/users/profile',
                'POST /api/users/avatar'
            ]
        ],

        'service-categories' => [
            'name' => 'Service Categories',
            'description' => 'Service category and subcategory management',
            'type' => 'business',
            'category' => 'services',
            'milestones' => [2],
            'dependencies' => ['auth-system'],
            'components' => [
                'controllers' => ['CategoryController', 'EServiceController'],
                'models' => ['Category', 'EService'],
                'routes' => ['api/categories', 'api/e_services'],
                'migrations' => ['create_categories_table', 'create_e_services_table', 'create_e_service_categories_table'],
                'views' => [
                    'admin' => ['categories/*', 'e_services/*'],
                    'customer-app' => ['screens/categories/*', 'screens/services/*'],
                    'vendor-app' => ['screens/services/*']
                ]
            ],
            'api_endpoints' => [
                'GET /api/categories',
                'GET /api/categories/{id}/subcategories',
                'GET /api/e_services',
                'GET /api/e_services/{id}'
            ]
        ],

        'booking-system' => [
            'name' => 'Booking System',
            'description' => 'Service booking and management',
            'type' => 'business',
            'category' => 'bookings',
            'milestones' => [3],
            'dependencies' => ['auth-system', 'service-categories', 'vendor-registration'],
            'components' => [
                'controllers' => ['BookingController', 'BookingStatusController'],
                'models' => ['Booking', 'BookingStatus', 'BookingAnswer'],
                'routes' => ['api/bookings'],
                'migrations' => ['create_bookings_table', 'create_booking_statuses_table', 'create_booking_answers_table'],
                'views' => [
                    'admin' => ['bookings/*'],
                    'customer-app' => ['screens/booking/*'],
                    'vendor-app' => ['screens/jobs/*']
                ]
            ],
            'api_endpoints' => [
                'POST /api/bookings',
                'GET /api/bookings',
                'GET /api/bookings/{id}',
                'PUT /api/bookings/{id}/status'
            ]
        ],

        'payment-gateway-integration' => [
            'name' => 'Payment Gateway Integration',
            'description' => 'Payment processing and transaction management',
            'type' => 'integration',
            'category' => 'payments',
            'milestones' => [4],
            'dependencies' => ['booking-system'],
            'components' => [
                'controllers' => ['PaymentController', 'TransactionController'],
                'models' => ['Payment', 'Transaction', 'Refund'],
                'services' => ['PaymentGatewayService'],
                'routes' => ['api/payments'],
                'migrations' => ['create_payments_table', 'create_transactions_table', 'create_refunds_table'],
                'views' => [
                    'admin' => ['payments/*'],
                    'customer-app' => ['screens/payment/*'],
                    'vendor-app' => ['screens/earnings/*']
                ]
            ],
            'api_endpoints' => [
                'POST /api/payments',
                'GET /api/payments/{id}',
                'POST /api/payments/{id}/refund'
            ]
        ],

        'vendor-registration' => [
            'name' => 'Vendor Registration',
            'description' => 'Vendor onboarding and registration process',
            'type' => 'business',
            'category' => 'vendors',
            'milestones' => [2],
            'dependencies' => ['auth-system'],
            'components' => [
                'controllers' => ['EProvider\UserAPIController'],
                'models' => ['EProvider'],
                'routes' => ['api/provider'],
                'migrations' => ['create_e_providers_table'],
                'views' => [
                    'admin' => ['e_providers/*'],
                    'vendor-app' => ['screens/auth/*', 'screens/profile/*']
                ]
            ],
            'api_endpoints' => [
                'POST /api/provider/register/createAccountRequest',
                'POST /api/provider/login',
                'GET /api/provider/logout',
                'POST /api/provider/register/sendOtpToEmail',
                'POST /api/provider/register/verifyEmailOtp',
                'POST /api/provider/register/submit-phone',
                'POST /api/provider/register/verify-phone-otp',
                'GET /api/provider/getAvailableWorkLocation',
                'POST /api/provider/submitWorkLocation',
                'GET /api/provider/getAvailableSkills',
                'GET /api/provider/getSkillDetails/*',
                'POST /api/provider/saveSelectedSkills',
                'GET /api/provider/user',
                'GET /api/provider/e_providers',
                'GET /api/provider/e_services',
                'POST /api/provider/availability_hours',
                'POST /api/provider/awards',
                'POST /api/provider/experiences'
            ]
        ],

        'vendor-verification' => [
            'name' => 'Vendor Verification',
            'description' => 'Vendor onboarding and verification process',
            'type' => 'business',
            'category' => 'vendors',
            'milestones' => [2],
            'dependencies' => ['auth-system'],
            'components' => [
                'controllers' => ['EProvider\ProviderVerificationAPIController'],
                'models' => ['ProviderVerification'],
                'routes' => ['api/provider'],
                'migrations' => ['create_provider_verifications_table'],
                'views' => [
                    'admin' => ['e_providers/*'],
                    'vendor-app' => ['screens/auth/*', 'screens/profile/*']
                ]
            ],
            'api_endpoints' => [
                'POST /api/provider/verification/start',
                'POST /api/provider/verification/status',
                'POST /api/provider/verification/start',
                'POST /api/provider/verification/status',
                'POST /api/provider/verification/restart',
                'POST /api/provider/webhooks/persona',
            ]
        ],

        'service-wizard' => [
            'name' => 'Service Wizard',
            'description' => 'Dynamic service question wizard for bookings',
            'type' => 'business',
            'category' => 'bookings',
            'milestones' => [3],
            'dependencies' => ['auth-system', 'service-categories', 'vendor-registration'],
            'components' => [
                'controllers' => ['ServiceQuestionAPIController', 'ServiceWizardAPIController'], // Admin: EServiceController@questions
                'models' => ['ServiceQuestion'],
                'repositories' => ['ServiceQuestionRepository'],
                'routes' => ['api/service_questions', 'api/service_wizard'],
                'migrations' => ['2026_02_13_175800_create_service_questions_table'],
                'views' => [
                    'admin' => ['service_questions/*', 'service_wizard/*'],
                    'customer-app' => ['screens/booking/*'],
                    'vendor-app' => ['screens/jobs/*']
                ]
            ],
            'api_endpoints' => [
                'GET /api/service_questions',
                'GET /api/service_questions/{id}',
                'POST /api/service_questions',
                'PUT /api/service_questions/{id}',
                'DELETE /api/service_questions/{id}',
                'GET /api/services/{serviceId}/questions',
                'GET /api/services/{serviceId}/wizard/questions',
                'POST /api/services/{serviceId}/wizard/submit',
                'GET /api/bookings/{bookingId}/wizard'
            ]
        ],

        'push-notifications' => [
            'name' => 'Push Notifications',
            'description' => 'Firebase push notification system',
            'type' => 'integration',
            'category' => 'notifications',
            'milestones' => [5],
            'dependencies' => ['booking-system'],
            'components' => [
                'controllers' => ['NotificationController'],
                'models' => ['Notification', 'NotificationTemplate'],
                'services' => ['FCMService', 'NotificationService'],
                'routes' => ['api/notifications'],
                'migrations' => ['create_notifications_table', 'create_notification_templates_table'],
                'views' => [
                    'admin' => ['notifications/*'],
                    'customer-app' => ['services/NotificationService'],
                    'vendor-app' => ['services/NotificationService']
                ]
            ],
            'api_endpoints' => [
                'POST /api/notifications/send',
                'GET /api/notifications',
                'PUT /api/notifications/{id}/read'
            ]
        ]
    ],

    /*
    |--------------------------------------------------------------------------
    | Navigation Configuration
    |--------------------------------------------------------------------------
    */

    'navigation' => [
        1 => [
            'enabled' => ['dashboard', 'users', 'settings'],
            'disabled' => ['categories', 'addresses', 'services', 'vendors', 'bookings', 'payments', 'analytics', 'notifications']
        ],
        2 => [
            'enabled' => ['dashboard', 'users', 'categories', 'addresses', 'geography', 'services', 'vendors', 'settings'],
            'disabled' => ['bookings', 'payments', 'analytics', 'notifications']
        ],
        3 => [
            'enabled' => ['dashboard', 'users', 'categories', 'addresses', 'geography', 'services', 'vendors', 'bookings', 'service-wizard', 'settings'],
            'disabled' => ['payments', 'analytics', 'notifications']
        ],
        4 => [
            'enabled' => ['dashboard', 'users', 'categories', 'addresses', 'geography', 'services', 'vendors', 'bookings', 'payments', 'settings'],
            'disabled' => ['analytics', 'notifications']
        ],
        5 => [
            'enabled' => ['dashboard', 'users', 'categories', 'addresses', 'geography', 'services', 'vendors', 'bookings', 'payments', 'notifications', 'settings'],
            'disabled' => ['analytics']
        ],
        6 => [
            'enabled' => ['dashboard', 'users', 'categories', 'addresses', 'geography', 'services', 'vendors', 'bookings', 'payments', 'notifications', 'analytics', 'monitoring', 'settings'],
            'disabled' => []
        ]
    ],

    /*
    |--------------------------------------------------------------------------
    | API Endpoint Patterns
    |--------------------------------------------------------------------------
    */

    'api_patterns' => [
        1 => [
            'enabled' => [
                // Authentication
                '/api/login',
                '/api/register',
                '/api/send_otp',
                '/api/verify_otp',
                '/api/send_reset_link_email',
                '/api/logout',
                // Customer Registration Flow (4-step with OTP)
                '/api/auth/register/start',
                '/api/auth/register/verify-email-otp',
                '/api/auth/register/submit-phone',
                '/api/auth/register/verify-phone-otp',
                '/api/auth/register/resend-otp',
                // User Management
                '/api/user',
                '/api/user/password',
                '/api/users',
                '/api/users/*',
                // Settings
                '/api/settings',
                '/api/translations',
                '/api/supported_locales',
                '/api/modules',
                // Addresses (Auth Required)
                '/api/addresses',
                '/api/addresses/*',
                // Notifications (Auth Required)
                '/api/notifications',
                '/api/notifications/*',
                // Uploads (Auth Required)
                '/api/uploads/*'
            ],
            'disabled' => [
                '/api/categories/*',
                '/api/e_services/*',
                '/api/provider/*',
                '/api/bookings/*',
                '/api/payments/*',
                '/api/search',
                '/api/pincodes/*'
            ]
        ],
        2 => [
            'enabled' => [
                // Milestone 1 - Authentication & User Management
                '/api/login',
                '/api/register',
                '/api/send_otp',
                '/api/verify_otp',
                '/api/send_reset_link_email',
                '/api/logout',
                // Milestone 1 - Customer Registration Flow (4-step with OTP)
                '/api/auth/register/start',
                '/api/auth/register/verify-email-otp',
                '/api/auth/register/submit-phone',
                '/api/auth/register/verify-phone-otp',
                '/api/auth/register/resend-otp',
                // Milestone 1 - User Management
                '/api/user',
                '/api/user/password',
                '/api/users',
                '/api/users/*',
                // Milestone 1 - Settings
                '/api/settings',
                '/api/translations',
                '/api/supported_locales',
                '/api/modules',
                // Milestone 1 - Addresses
                '/api/addresses',
                '/api/addresses/*',
                // Milestone 1 - Notifications
                '/api/notifications',
                '/api/notifications/*',
                // Milestone 1 - Uploads
                '/api/uploads/*',
                // Milestone 2 - Categories
                '/api/categories',
                '/api/categories/*',
                // Milestone 2 - Services
                '/api/e_services',
                '/api/e_services/*',
                '/api/galleries',
                '/api/galleries/*',
                // Milestone 2 - Service Questions
                '/api/service_questions',
                '/api/service_questions/*',
                '/api/services/*/questions',
                // Milestone 2 - Service Attributes
                '/api/services/*/attributes',
                '/api/services/*/attributes/*',
                '/api/attributes/*',
                // Milestone 2 - Search
                '/api/search',
                // Milestone 2 - Providers
                '/api/e_providers',
                '/api/e_providers/*',
                '/api/availability_hours',
                '/api/availability_hours/*',
                '/api/awards',
                '/api/awards/*',
                '/api/experiences',
                '/api/experiences/*',
                // Milestone 2 - Provider Listing
                '/api/services/*/providers',
                // Milestone 2 - Provider Registration (Public)
                '/api/provider/register',
                '/api/provider/login',
                '/api/provider/send_otp',
                '/api/provider/verify_otp',
                '/api/provider/send_reset_link_email',
                '/api/provider/logout',
                '/api/provider/settings',
                '/api/provider/translations',
                '/api/provider/supported_locales',
                // Milestone 2 - Provider Auth Routes
                '/api/provider/user',
                '/api/provider/register/sendOtpToEmail',
                '/api/provider/register/createAccountRequest',
                '/api/provider/register/verifyEmailOtp',
                '/api/provider/register/submit-phone',
                '/api/provider/register/verify-phone-otp',
                '/api/provider/register/resend-otp',
                '/api/provider/getAvailableWorkLocation',
                '/api/provider/submitWorkLocation',
                '/api/provider/getAvailableSkills',
                '/api/provider/getSkillDetails/*',
                '/api/provider/saveSelectedSkills',
                '/api/provider/verification/start',
                '/api/provider/verification/status',
                '/api/provider/verification/restart',
                '/api/provider/webhooks/persona',
                '/api/provider/e_providers',
                '/api/provider/e_providers/*',
                '/api/provider/e_services',
                '/api/provider/availability_hours',
                '/api/provider/availability_hours/*',
                '/api/provider/awards',
                '/api/provider/awards/*',
                '/api/provider/experiences',
                '/api/provider/experiences/*',
                '/api/provider/e_provider_types',
                '/api/provider/taxes',
                '/api/provider/employees',
                // Milestone 2 - Provider Onboarding
                '/api/provider/profile-photo',
                '/api/provider/personal-info',
                '/api/provider/tax-banking',
                '/api/provider/categories',
                '/api/provider/categories/*',
                '/api/provider/onboarding/*',
                '/api/provider/verification-status',
                '/api/provider/documents',
                '/api/provider/documents/*',
                '/api/provider/service-pincodes',
                '/api/provider/dashboard',
                // Milestone 2 - Pincodes
                '/api/pincodes',
                '/api/pincodes/*',
                '/api/admin/pincodes/*',
                '/api/admin/documents/*',
                // Milestone 2 - Geography (EXT-11)
                '/api/geography/states',
                '/api/geography/states/*',
                '/api/geography/districts/*',
                '/api/geography/cities/*',
                '/api/geography/all',
                '/api/geography/cities/search',
                // Milestone 2 - Reviews
                '/api/e_service_reviews',
                '/api/e_service_reviews/*',
                // Milestone 2 - FAQ & Help
                '/api/faq_categories',
                '/api/faq_categories/*',
                '/api/faqs',
                '/api/faqs/*',
                // Milestone 2 - Custom Pages
                '/api/custom_pages',
                '/api/custom_pages/*',
                // Milestone 2 - Currencies
                '/api/currencies',
                '/api/currencies/*',
                // Milestone 2 - Slides
                '/api/slides',
                '/api/slides/*',
                // Milestone 2 - Booking Statuses (for display only)
                '/api/booking_statuses',
                '/api/booking_statuses/*'
            ],
            'disabled' => [
                // Milestone 3 - Booking & Wizard
                '/api/bookings',
                '/api/bookings/*',
                '/api/services/*/wizard/*',
                // Milestone 4 - Payments
                '/api/payments/*',
                '/api/payment_methods',
                '/api/wallets',
                '/api/wallets/*',
                '/api/wallet_transactions',
                '/api/coupons',
                '/api/coupons/*',
                '/api/earnings',
                '/api/earnings/*',
                '/api/e_provider_payouts',
                '/api/e_provider_payouts/*',
                '/api/favorites',
                '/api/favorites/*'
            ]
        ],
        3 => [
            'enabled' => [
                // All Milestone 1 & 2 endpoints
                '/api/login',
                '/api/register',
                '/api/send_otp',
                '/api/verify_otp',
                '/api/send_reset_link_email',
                '/api/logout',
                '/api/user',
                '/api/users',
                '/api/users/*',
                '/api/settings',
                '/api/translations',
                '/api/supported_locales',
                '/api/modules',
                '/api/addresses',
                '/api/addresses/*',
                '/api/notifications',
                '/api/notifications/*',
                '/api/uploads/*',
                '/api/categories',
                '/api/categories/*',
                '/api/e_services',
                '/api/e_services/*',
                '/api/galleries',
                '/api/galleries/*',
                '/api/service_questions',
                '/api/service_questions/*',
                '/api/services/*/questions',
                '/api/services/*/attributes',
                '/api/services/*/attributes/*',
                '/api/attributes/*',
                '/api/search',
                '/api/e_providers',
                '/api/e_providers/*',
                '/api/availability_hours',
                '/api/availability_hours/*',
                '/api/awards',
                '/api/awards/*',
                '/api/experiences',
                '/api/experiences/*',
                '/api/services/*/providers',
                '/api/provider/*',
                '/api/pincodes',
                '/api/pincodes/*',
                '/api/admin/pincodes/*',
                '/api/admin/documents/*',
                // Milestone 3 - Geography (EXT-11)
                '/api/geography/states',
                '/api/geography/states/*',
                '/api/geography/districts/*',
                '/api/geography/cities/*',
                '/api/geography/all',
                '/api/geography/cities/search',
                '/api/e_service_reviews',
                '/api/e_service_reviews/*',
                '/api/faq_categories',
                '/api/faq_categories/*',
                '/api/faqs',
                '/api/faqs/*',
                '/api/custom_pages',
                '/api/custom_pages/*',
                '/api/currencies',
                '/api/currencies/*',
                '/api/slides',
                '/api/slides/*',
                '/api/booking_statuses',
                '/api/booking_statuses/*',
                // Milestone 3 - Service Wizard
                '/api/services/*/wizard/*',
                '/api/bookings/*/wizard',
                '/api/bookings/*/wizard/*',
                // Milestone 3 - Price Calculation
                '/api/bookings/calculate-price',
                '/api/bookings/price-breakdown',
                // Milestone 3 - Bookings
                '/api/bookings',
                '/api/bookings/*'
            ],
            'disabled' => [
                // Milestone 4 - Payments
                '/api/payments/*',
                '/api/payment_methods',
                '/api/wallets',
                '/api/wallets/*',
                '/api/wallet_transactions',
                '/api/coupons',
                '/api/coupons/*',
                '/api/earnings',
                '/api/earnings/*',
                '/api/e_provider_payouts',
                '/api/e_provider_payouts/*',
                '/api/favorites',
                '/api/favorites/*'
            ]
        ],
        4 => [
            'enabled' => [
                '/api/auth/*',
                '/api/users/*',
                '/api/categories',
                '/api/categories/*',
                '/api/e_services',
                '/api/e_services/*',
                '/api/vendors/*',
                '/api/bookings/*',
                '/api/addresses/*',
                '/api/payments/*',
                '/api/transactions/*',
                '/api/settings/*'
            ],
            'disabled' => [
                '/api/notifications/*'
            ]
        ],
        5 => [
            'enabled' => [
                '/api/auth/*',
                '/api/users/*',
                '/api/categories',
                '/api/categories/*',
                '/api/e_services',
                '/api/e_services/*',
                '/api/vendors/*',
                '/api/bookings/*',
                '/api/addresses/*',
                '/api/payments/*',
                '/api/transactions/*',
                '/api/notifications/*',
                '/api/reviews/*',
                '/api/ratings/*',
                '/api/faqs/*',
                '/api/settings/*'
            ],
            'disabled' => []
        ],
        6 => [
            'enabled' => ['*'],
            'disabled' => []
        ]
    ],

    /*
    |--------------------------------------------------------------------------
    | Component Path Mapping
    |--------------------------------------------------------------------------
    */

    'paths' => [
        'controllers' => 'app/Http/Controllers/',
        'models' => 'app/Models/',
        'middleware' => 'app/Http/Middleware/',
        'routes' => 'routes/',
        'migrations' => 'database/migrations/',
        'seeders' => 'database/seeders/',
        'config' => 'config/',
        'services' => 'app/Services/',
        'repositories' => 'app/Repositories/',
        'views' => [
            'admin' => 'resources/views/',
            'customer-app' => 'mobile/customer_app/lib/',
            'vendor-app' => 'mobile/vendor_app/lib/'
        ]
    ],

    /*
    |--------------------------------------------------------------------------
    | Build Configuration
    |--------------------------------------------------------------------------
    */

    'build' => [
        'output_directory' => storage_path('milestone_builds'),
        'exclude_patterns' => [
            '.git/*',
            'node_modules/*',
            'vendor/*',
            'storage/logs/*',
            '.env*'
        ],
        'include_base_files' => [
            'composer.json',
            'package.json',
            'artisan',
            '.gitignore',
            'README.md'
        ]
    ]
];
