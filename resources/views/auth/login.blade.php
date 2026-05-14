@extends('layouts.auth.default')
@section('content')

    <h2 class="auth-title">Welcome back 👋</h2>
    <p class="auth-subtitle">Sign in to your admin account</p>

    <div class="login-card-body">

        <form action="{{ url('/login') }}" method="post">
            {!! csrf_field() !!}

            <div class="input-group mb-3">
                <input value="{{ old('email') }}" type="email"
                    class="form-control {{ $errors->has('email') ? 'is-invalid' : '' }}" name="email"
                    placeholder="{{ __('auth.email') }}" aria-label="{{ __('auth.email') }}">
                <div class="input-group-append">
                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                </div>
                @if ($errors->has('email'))
                    <div class="invalid-feedback">{{ $errors->first('email') }}</div>
                @endif
            </div>

            <div class="input-group mb-3">
                <input value="{{ old('password') }}" type="password"
                    class="form-control {{ $errors->has('password') ? 'is-invalid' : '' }}" name="password"
                    placeholder="{{ __('auth.password') }}" aria-label="{{ __('auth.password') }}">
                <div class="input-group-append">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                </div>
                @if ($errors->has('password'))
                    <div class="invalid-feedback">{{ $errors->first('password') }}</div>
                @endif
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="icheck-primary">
                    <input type="checkbox" id="remember" name="remember">
                    <label for="remember">{{ __('auth.remember_me') }}</label>
                </div>
                <a href="{{ url('/password/reset') }}" style="font-size:13px;">{{ __('auth.forgot_password') }}</a>
            </div>

            <button type="submit" class="btn btn-primary btn-block mb-3">
                {{ __('auth.login') }}
            </button>

            @if (config('installer.demo_app'))
                <div class="card card-outline card-primary mb-3">
                    <div class="card-body py-2 px-3" style="font-size:12px;">
                        <div><strong>Admin</strong> — admin@demo.com / 123456</div>
                        <div><strong>Provider</strong> — provider@demo.com / 123456</div>
                        <div><strong>Customer</strong> — customer@demo.com / 123456</div>
                    </div>
                </div>
            @endif

        </form>

        @if (setting('enable_facebook', false) || setting('enable_google', false) || setting('enable_twitter', false))
            <div class="social-auth-links text-center mb-3">
                <p class="text-uppercase" style="font-size:11px; color:#aaa; letter-spacing:1px;">— or continue with —</p>
                @if (setting('enable_facebook', false))
                    <a href="{{ url('login/facebook') }}" class="btn btn-block btn-facebook mb-2">
                        <i class="fab fa-facebook mr-2"></i> {{ __('auth.login_facebook') }}
                    </a>
                @endif
                @if (setting('enable_google', false))
                    <a href="{{ url('login/google') }}" class="btn btn-block btn-google mb-2">
                        <i class="fab fa-google mr-2"></i> {{ __('auth.login_google') }}
                    </a>
                @endif
                @if (setting('enable_twitter', false))
                    <a href="{{ url('login/twitter') }}" class="btn btn-block btn-twitter mb-2">
                        <i class="fab fa-twitter mr-2"></i> {{ __('auth.login_twitter') }}
                    </a>
                @endif
            </div>
        @endif

        <p class="text-center mb-0" style="font-size:13px; color:#888;">
            Don't have an account?
            <a href="{{ url('/register') }}">{{ __('auth.register_new_member') }}</a>
        </p>

    </div>

@endsection
