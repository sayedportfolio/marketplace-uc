.
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="UTF-8">
    <title>{{ setting('app_name') }} | {{ setting('app_short_description') }}</title>
    <meta content='width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no' name='viewport'>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/handykea-icon.svg') }}" />
    <link rel="alternate icon" type="image/png" href="{{ $app_logo ?? asset('images/handykea-logo.png') }}" />
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome-free/css/all.min.css') }}">

    @stack('css_lib')
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100;200;300;400;500;600;700;800;900&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/overlayScrollbars/css/OverlayScrollbars.min.css') }}">
    <link rel="stylesheet" href="{{ asset('dist/css/adminlte.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/styles.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/handykea.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/handykea-logo.css') }}">
    <link rel="stylesheet" href="{{ asset('css/handykea-admin.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/theme.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/' . setting('theme_color', 'primary') . '.min.css') }}">
    @yield('css_custom')
</head>

<body
    class="@if (in_array(app()->getLocale(), ['ar', 'ku', 'fa', 'ur', 'he', 'ha', 'ks'])) rtl @else ltr @endif layout-fixed layout-navbar-fixed layout-footer-fixed sidebar-mini {{ setting('theme_color') }} {{ setting('theme_contrast', '') }}-mode"
    data-scrollbar-auto-hide="l" data-scrollbar-theme="os-theme-dark">
    <div class="wrapper">
        <!-- Premium Header/Navbar -->
        <nav class="main-header navbar navbar-expand navbar-dark bg-primary border-bottom-0">
            <div class="container-fluid">
                <!-- Left navbar links -->
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link text-white" data-widget="pushmenu" href="#" role="button">
                            <i class="fas fa-bars"></i>
                        </a>
                    </li>
                    <li class="nav-item d-none d-sm-inline-block">
                        <a href="{{ url('dashboard') }}" class="nav-link text-white">
                            <i class="fas fa-tachometer-alt me-2"></i>{{ trans('lang.dashboard') }}
                        </a>
                    </li>
                </ul>

                <!-- Right navbar links -->
                <ul class="navbar-nav ms-auto">
                    <!-- Construction Mode Indicator -->
                    @if (env('APP_CONSTRUCTION', false))
                        <li class="nav-item">
                            <a class="nav-link text-warning" href="#">
                                <i class="fas fa-info-circle me-2"></i>
                                {{ env('APP_CONSTRUCTION', '') }}
                            </a>
                        </li>
                    @endif

                    <!-- Favorites -->
                    @can('favorites.index')
                        <li class="nav-item">
                            <a class="nav-link {{ Request::is('favorites*') ? 'active' : '' }}"
                                href="{{ route('favorites.index') }}">
                                <i class="fas fa-heart"></i>
                            </a>
                        </li>
                    @endcan

                    <!-- Notifications -->
                    @can('notifications.index')
                        <li class="nav-item">
                            <a class="nav-link {{ Request::is('notifications*') ? 'active' : '' }}"
                                href="{!! route('notifications.index') !!}">
                                <i class="fas fa-bell"></i>
                            </a>
                        </li>
                    @endcan

                    <!-- Language Dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle text-white" data-toggle="dropdown" href="#">
                            <i class="fas fa-globe me-2"></i>
                            {!! Str::upper(app()->getLocale()) !!}
                        </a>
                        <div class="dropdown-menu dropdown-menu-end">
                            <form action="{{ url('settings/updateLanguage') }}" method="POST" id="languages-form"
                                style="display:none;">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="locale" id="current-language"
                                    value="{{ app()->getLocale() }}">
                            </form>
                            @foreach (getAvailableLanguages() as $locale => $lang)
                                <a href="#" class="dropdown-item @if (app()->getLocale() == $locale) active @endif"
                                    onclick="changeLanguage('{{ $locale }}')">
                                    <i class="fas fa-circle me-2"></i> {{ $lang }}
                                </a>
                            @endforeach
                        </div>
                    </li>

                    <!-- User Dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" data-toggle="dropdown"
                            href="#">
                            <img src="{{ auth()->user()->getFirstMediaUrl('avatar', 'icon') }}" class="rounded-circle"
                                style="width: 32px; height: 32px; object-fit: cover;" alt="User Image">
                            <span class="d-none d-md-inline">{{ auth()->user()->name }}</span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end">
                            <a href="{{ route('users.profile') }}" class="dropdown-item">
                                <i class="fas fa-user me-2"></i>
                                {{ trans('lang.user_profile') }}
                            </a>
                            <div class="dropdown-divider"></div>
                            <a href="{!! url('/logout') !!}" class="dropdown-item"
                                onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                <i class="fas fa-sign-out-alt me-2"></i>
                                {{ __('auth.logout') }}
                            </a>
                            <form id="logout-form" action="{{ url('/logout') }}" method="POST"
                                style="display: none;">
                                {{ csrf_field() }}
                            </form>
                        </div>
                    </li>
                </ul>
            </div>
        </nav>

        <!-- Premium Sidebar -->
        <aside class="main-sidebar sidebar-dark-primary elevation-2">
            <!-- Brand Logo -->
            <a href="{{ url('dashboard') }}" class="brand-link">
                <img src="{{ $app_logo ?? asset('images/handykea-logo-light.svg') }}"
                    alt="{{ setting('app_name') }}" class="brand-image img-circle elevation-3">
                <span class="brand-text font-weight-light">{{ setting('app_name') }}</span>
            </a>

            <div class="sidebar">
                <!-- Sidebar Menu -->
                <nav class="mt-2">
                    <ul class="nav nav-pills nav-sidebar flex-column nav-flat nav-compact" data-widget="treeview"
                        role="menu" data-accordion="false">
                        @if (isset($isMilestoneMode) && $isMilestoneMode)
                            @include('layouts.milestone_menu', ['icons' => true])
                        @else
                            @include('layouts.menu', ['icons' => true])
                        @endif
                    </ul>
                </nav>
            </div>
        </aside>

        <!-- Content Wrapper -->
        <div class="content-wrapper">
            @yield('content')
        </div>

        <!-- Premium Footer -->
        <footer class="main-footer bg-white border-top-0 shadow-sm">
            <div class="container-fluid">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <strong>Copyright © {{ date('Y') }} <a
                                href="{{ url('/') }}">{{ setting('app_name') }}</a>.</strong>
                        <span class="text-muted">All rights reserved.</span>
                    </div>
                    <div class="col-md-6 text-end">
                        <span class="text-muted">Version</span>
                        <b
                            class="ms-2">{{ implode('.', str_split(substr(config('installer.currentVersion', 'v100'), 1, 3))) }}</b>
                    </div>
                </div>
            </div>
        </footer>
    </div>

    <!-- jQuery -->
    <script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('vendor/bootstrap-v4-rtl/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('vendor/overlayScrollbars/js/jquery.overlayScrollbars.min.js') }}"></script>

    <!-- Firebase -->
    <script src="{{ asset('https://www.gstatic.com/firebasejs/7.2.0/firebase-app.js') }}"></script>
    <script src="{{ asset('https://www.gstatic.com/firebasejs/7.2.0/firebase-messaging.js') }}"></script>

    <script type="text/javascript">
        @include('vendor.notifications.init_firebase')
    </script>

    <script type="text/javascript">
        const messaging = firebase.messaging();
        navigator.serviceWorker.register("{{ url('firebase/sw-js') }}")
            .then((registration) => {
                messaging.useServiceWorker(registration);
                messaging.requestPermission()
                    .then(function() {
                        console.log('Notification permission granted.');
                        getRegToken();
                    })
                    .catch(function(err) {
                        console.log('Unable to get permission to notify.', err);
                    });
                messaging.onMessage(function(payload) {
                    console.log("Message received. ", payload);
                    notificationTitle = payload.data.title;
                    notificationOptions = {
                        body: payload.data.body,
                        icon: payload.data.icon,
                        image: payload.data.image
                    };
                    var notification = new Notification(notificationTitle, notificationOptions);
                });
            });

        function getRegToken() {
            messaging.getToken().then(function(currentToken) {
                    if (currentToken) {
                        saveToken(currentToken);
                        console.log(currentToken);
                    } else {
                        console.log('No Instance ID token available. Request permission to generate one.');
                    }
                })
                .catch(function(err) {
                    console.log('An error occurred while retrieving token. ', err);
                });
        }

        function saveToken(currentToken) {
            $.ajax({
                type: "POST",
                data: {
                    'device_token': currentToken,
                    'api_token': '{!! auth()->user()->api_token !!}'
                },
                url: '{!! url('api/users', ['id' => auth()->id()]) !!}',
                success: function(data) {},
                error: function(err) {
                    console.log(err);
                }
            });
        }

        function changeLanguage(locale) {
            event.preventDefault();
            document.getElementById('current-language').value = locale;
            document.getElementById('languages-form').submit();
        }
    </script>

    @stack('scripts_lib')
    <script src="{{ asset('dist/js/adminlte.min.js') }}"></script>
    <script src="{{ asset('js/scripts.min.js') }}"></script>
    @stack('scripts')

    {{-- Global inline field validation errors --}}
    @if ($errors->any())
        <script>
            (function() {
                var fieldErrors = @json($errors->toArray());

                $(document).ready(function() {
                    $.each(fieldErrors, function(field, messages) {
                        var msg = Array.isArray(messages) ? messages[0] : messages;

                        // Build selector — handle array fields like "options[]" -> "options"
                        var baseName = field.replace(/\.\d+$/, '').replace(/\[\]$/, '');

                        // Try multiple selector strategies
                        var $input = $('[name="' + field + '"]')
                            .add('[name="' + baseName + '"]')
                            .add('[name="' + baseName + '[]"]')
                            .not('[type="hidden"]')
                            .first();

                        if ($input.length === 0) return;

                        // Add Bootstrap is-invalid class
                        $input.addClass('is-invalid');

                        // Remove any existing error for this field
                        $input.closest('.form-group, .input-group').find('.invalid-feedback').remove();

                        // Append error message
                        var $err = $('<div class="invalid-feedback" style="display:block">' + msg +
                            '</div>');

                        // For input-group wrappers, append after the wrapper
                        var $inputGroup = $input.closest('.input-group');
                        if ($inputGroup.length) {
                            $inputGroup.after($err);
                        } else {
                            $input.after($err);
                        }
                    });
                });
            })();
        </script>
    @endif
    <script>
        // Fix: add extra bottom space after AdminLTE sets margin-bottom on content-wrapper
        $(document).ready(function() {
            var $cw = $('.content-wrapper');
            var current = parseInt($cw.css('margin-bottom')) || 0;
            $cw.css('margin-bottom', (current + 48) + 'px');
        });
    </script>
    <script>
        // ── Global form submit loader — prevents duplicate submissions ──
        $(document).on('submit', 'form', function() {
            var $form = $(this);

            // Skip forms that opt-out, or DataTable/search/filter forms
            if ($form.hasClass('no-loader') || $form.attr('method') === 'get') return;

            // Find the submit button inside this form
            var $btn = $form.find('[type="submit"]').not('[data-no-loader]').first();
            if (!$btn.length) return;

            // Prevent double submit
            if ($form.data('submitting')) return false;
            $form.data('submitting', true);

            // Save original content and disable
            var originalHtml = $btn.html();
            var originalWidth = $btn.outerWidth();
            $btn.css('min-width', originalWidth + 'px')
                .prop('disabled', true)
                .html('<i class="fas fa-spinner fa-spin mr-1"></i>Processing...');

            // Safety fallback — re-enable after 15s in case of error
            setTimeout(function() {
                $btn.prop('disabled', false).html(originalHtml).css('min-width', '');
                $form.data('submitting', false);
            }, 15000);
        });
    </script>
</body>

</html>
