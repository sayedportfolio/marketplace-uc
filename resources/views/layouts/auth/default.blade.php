<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ setting('app_name') }} | {{ setting('app_short_description') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/handykea-icon.svg') }}" />
    <link rel="alternate icon" type="image/png" href="{{ $app_logo ?? asset('images/handykea-logo.png') }}" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Poppins:300,400,500,600,700&display=fallback">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome-free/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/icheck-bootstrap/icheck-bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('dist/css/adminlte.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/styles.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/handykea.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/handykea-logo.css') }}">
    <link rel="stylesheet" href="{{ asset('css/handykea-admin.min.css') }}">
    @stack('js_lib')
    <style>
        * {
            box-sizing: border-box;
        }

        body.login-page,
        body.register-page {
            background: #f0f2f5;
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .auth-wrapper {
            display: flex;
            width: 100%;
            max-width: 960px;
            min-height: 560px;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.12);
        }

        /* Left panel */
        .auth-left {
            flex: 1;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 50px 40px;
            color: #fff;
            position: relative;
            overflow: hidden;
        }

        .auth-left::before {
            content: '';
            position: absolute;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.06);
            border-radius: 50%;
            top: -80px;
            right: -80px;
        }

        .auth-left::after {
            content: '';
            position: absolute;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.06);
            border-radius: 50%;
            bottom: -60px;
            left: -60px;
        }

        .auth-left .brand-logo {
            margin-bottom: 30px;
            z-index: 1;
        }

        .auth-left .brand-logo img {
            max-height: 60px;
            filter: brightness(0) invert(1) drop-shadow(0 2px 8px rgba(0, 0, 0, 0.15));
        }

        .auth-left h2 {
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 12px;
            z-index: 1;
            text-align: center;
        }

        .auth-left p {
            font-size: 14px;
            opacity: 0.85;
            text-align: center;
            line-height: 1.7;
            z-index: 1;
            max-width: 280px;
        }

        .auth-left .feature-list {
            list-style: none;
            padding: 0;
            margin: 30px 0 0;
            z-index: 1;
        }

        .auth-left .feature-list li {
            font-size: 13px;
            opacity: 0.9;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .auth-left .feature-list li i {
            background: rgba(255, 255, 255, 0.2);
            width: 28px;
            height: 28px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            flex-shrink: 0;
        }

        /* Right panel */
        .auth-right {
            width: 420px;
            background: #fff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 50px 45px;
        }

        .auth-right .auth-title {
            font-size: 22px;
            font-weight: 700;
            color: #1a1a2e;
            margin-bottom: 6px;
        }

        .auth-right .auth-subtitle {
            font-size: 13px;
            color: #888;
            margin-bottom: 30px;
        }

        /* Override AdminLTE login-card-body inside auth-right */
        .auth-right .login-card-body,
        .auth-right .register-card-body {
            padding: 0 !important;
            background: transparent !important;
        }

        .auth-right .login-card-body .login-box-msg,
        .auth-right .register-card-body .login-box-msg {
            display: none;
        }

        .auth-right .form-control {
            border-radius: 10px 0 0 10px !important;
            border: 1.5px solid #d0d5e8 !important;
            border-right: none !important;
            height: 48px !important;
            font-size: 14px !important;
            color: #333 !important;
            background: #fff !important;
            padding: 10px 16px !important;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .auth-right .form-control::placeholder {
            color: #aab0c6 !important;
            font-size: 13px;
        }

        .auth-right .form-control:focus {
            border-color: #667eea !important;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.12) !important;
            outline: none !important;
        }

        .auth-right .input-group {
            border-radius: 10px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.06);
        }

        .auth-right .input-group-append .input-group-text {
            border-radius: 0 10px 10px 0 !important;
            border: 1.5px solid #d0d5e8 !important;
            border-left: none !important;
            background: #f4f6ff !important;
            color: #667eea !important;
            width: 48px !important;
            justify-content: center;
        }

        .auth-right .input-group-append .input-group-text i {
            width: auto !important;
            font-size: 14px;
        }

        .auth-right .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            border-radius: 10px;
            height: 46px;
            font-size: 14px;
            font-weight: 600;
            letter-spacing: 0.5px;
            transition: opacity 0.2s, transform 0.1s;
        }

        .auth-right .btn-primary:hover {
            opacity: 0.92;
            transform: translateY(-1px);
        }

        .auth-right .icheck-primary label {
            font-size: 13px;
            color: #666;
        }

        .auth-right a {
            color: #667eea;
            font-size: 13px;
        }

        .auth-right a:hover {
            color: #764ba2;
        }

        .auth-right .social-auth-links p {
            font-size: 12px;
            color: #aaa;
        }

        .auth-right .btn-facebook,
        .auth-right .btn-google,
        .auth-right .btn-twitter {
            border-radius: 10px;
            font-size: 13px;
            height: 42px;
        }

        .auth-right .card-outline {
            border-radius: 10px;
            border-color: #667eea !important;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .auth-left {
                display: none;
            }

            .auth-right {
                width: 100%;
                padding: 40px 30px;
            }

            .auth-wrapper {
                max-width: 420px;
                border-radius: 16px;
            }
        }
    </style>
</head>

<body class="hold-transition login-page">

    <div class="auth-wrapper">
        <!-- Left decorative panel -->
        <div class="auth-left">
            <div class="brand-logo">
                <img src="{{ asset('images/handykea-logo-light.svg') }}" alt="{{ setting('app_name') }}"
                    onerror="this.onerror=null; this.src='{{ $app_logo ?? asset('images/handykea-logo.svg') }}'">
            </div>

            <ul class="feature-list">
                <li><i class="fas fa-chart-line"></i> Real-time analytics & reports</li>
                <li><i class="fas fa-users"></i> Manage providers & customers</li>
                <li><i class="fas fa-calendar-check"></i> Track bookings easily</li>
                <li><i class="fas fa-shield-alt"></i> Secure & reliable platform</li>
            </ul>
        </div>

        <!-- Right form panel -->
        <div class="auth-right">
            @yield('content')
        </div>
    </div>

    <script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('dist/js/adminlte.min.js') }}"></script>
    @stack('scripts')
</body>

</html>
