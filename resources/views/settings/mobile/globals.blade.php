@extends('layouts.settings.default')
@push('css_lib')
    <link rel="stylesheet" href="{{ asset('vendor/icheck-bootstrap/icheck-bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
@endpush
@section('settings_title', trans('lang.app_setting_mobile'))
@section('settings_content')
    @include('flash::message')
    @include('adminlte-templates::common.errors')
    <style>
        .mob-icheck[class*=icheck-] {
            margin-top: 0 !important;
            margin-bottom: 0 !important;
        }
    </style>

    {!! Form::open(['url' => ['settings/update'], 'method' => 'patch']) !!}

    {{-- Google Maps --}}
    <div class="card shadow-sm mb-3">
        <div class="card-header border-bottom py-2 px-3">
            <div class="d-flex align-items-center" style="gap:8px">
                <i class="fas fa-map-marked-alt" style="color:var(--primary)"></i>
                <span style="font-size:14px;font-weight:600">{!! trans('lang.app_setting_google_maps_key') !!}</span>
            </div>
        </div>
        <div class="card-body py-3 px-4">
            <div class="row">
                <div class="col-12 col-md-8">
                    <label class="text-muted mb-1" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">
                        {!! trans('lang.app_setting_google_maps_key') !!}
                    </label>
                    {!! Form::text(
                        'google_maps_key',
                        config('installer.demo_app', false)
                            ? 'AIzaSyAT07iMlfZ9bJt1gmGj9KhJDLFY8srI6dA'
                            : setting('google_maps_key', 'YOUR-GOOGLE-MAPS-KEY-HERE'),
                        ['class' => 'form-control form-control-sm', 'placeholder' => trans('lang.app_setting_google_maps_key_placeholder')],
                    ) !!}
                    <small class="form-text text-muted">{!! trans('lang.app_setting_google_maps_key_help') !!}</small>
                </div>
                <div class="col-12 col-md-4">
                    <label class="text-muted mb-1" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">
                        {{ trans('lang.app_setting_distance_unit') }}
                    </label>
                    {!! Form::select(
                        'distance_unit',
                        [
                            'km' => trans('lang.app_setting_km'),
                            'mi' => trans('lang.app_setting_mi'),
                        ],
                        setting('distance_unit', 'km'),
                        ['class' => 'select2 form-control form-control-sm'],
                    ) !!}
                    <small class="form-text text-muted">{{ trans('lang.app_setting_distance_unit_help') }}</small>
                </div>
            </div>
        </div>
    </div>

    {{-- Localisation --}}
    <div class="card shadow-sm mb-3">
        <div class="card-header border-bottom py-2 px-3">
            <div class="d-flex align-items-center" style="gap:8px">
                <i class="fas fa-globe" style="color:var(--primary)"></i>
                <span style="font-size:14px;font-weight:600">{!! trans('lang.app_setting_localisation') !!}</span>
            </div>
        </div>
        <div class="card-body py-3 px-4">
            <div class="row">
                <div class="col-12 col-md-6 mb-3">
                    <label class="text-muted mb-1" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">
                        {{ trans('lang.app_setting_mobile_language') }}
                    </label>
                    {!! Form::select('mobile_language', $mobileLanguages, setting('mobile_language', 'en'), [
                        'class' => 'select2 form-control form-control-sm',
                    ]) !!}
                    <small class="form-text text-muted">{{ trans('lang.app_setting_mobile_language_help') }}</small>
                </div>
                <div class="col-12 col-md-6 mb-3">
                    <label class="text-muted mb-1" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">
                        {{ trans('lang.app_setting_default_country_code') }}
                    </label>
                    {!! Form::select('default_country_code', $countries, setting('default_country_code', 'DE'), [
                        'class' => 'select2 form-control form-control-sm',
                    ]) !!}
                    <small class="form-text text-muted">{{ trans('lang.app_setting_default_country_code_help') }}</small>
                </div>
            </div>
        </div>
    </div>

    {{-- App Version --}}
    <div class="card shadow-sm mb-3">
        <div class="card-header border-bottom py-2 px-3">
            <div class="d-flex align-items-center" style="gap:8px">
                <i class="fas fa-mobile-alt" style="color:var(--primary)"></i>
                <span style="font-size:14px;font-weight:600">{!! trans('lang.app_setting_version') !!}</span>
            </div>
        </div>
        <div class="card-body py-3 px-4">
            <div class="row">
                <div class="col-12 col-md-6 mb-3">
                    <label class="text-muted mb-1" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">
                        {{ trans('lang.app_setting_app_version') }}
                    </label>
                    {!! Form::text('app_version', setting('app_version', '1.0.0'), [
                        'class' => 'form-control form-control-sm',
                        'placeholder' => trans('lang.app_setting_app_version_placeholder'),
                    ]) !!}
                    <small class="form-text text-muted">{!! trans('lang.app_setting_app_version_help') !!}</small>
                </div>
                <div class="col-12 col-md-6 mb-3">
                    <label class="text-muted mb-1 d-block"
                        style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">
                        {{ trans('lang.app_setting_enable_version') }}
                    </label>
                    <div class="d-flex align-items-center" style="gap:10px;margin-top:6px">
                        {!! Form::hidden('enable_version', 0) !!}
                        <div class="icheck-{{ setting('theme_color', 'primary') }} mob-icheck mb-0">
                            {!! Form::checkbox('enable_version', 1, setting('enable_version', true), ['id' => 'enable_version']) !!}
                            <label for="enable_version"
                                class="mb-0">{{ trans('lang.app_setting_enable_version') }}</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Submit --}}
    <div class="d-flex justify-content-end mt-2" style="gap:8px">
        <a href="{!! route('users.index') !!}" class="btn btn-default">
            <i class="fas fa-undo mr-1"></i>{{ trans('lang.cancel') }}
        </a>
        <button type="submit" class="btn bg-{{ setting('theme_color', 'primary') }} text-white">
            <i class="fas fa-save mr-1"></i>{{ trans('lang.save') }} {{ trans('lang.app_setting') }}
        </button>
    </div>

    {!! Form::close() !!}

@endsection
@push('scripts_lib')
    <script src="{{ asset('vendor/select2/js/select2.full.min.js') }}"></script>
@endpush
