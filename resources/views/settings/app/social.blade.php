@extends('layouts.settings.default')
@push('css_lib')
    <link rel="stylesheet" href="{{ asset('vendor/icheck-bootstrap/icheck-bootstrap.min.css') }}">
@endpush
@section('settings_title', trans('lang.app_setting_social'))
@section('settings_content')
    @include('flash::message')
    @include('adminlte-templates::common.errors')
    <style>
        .social-icheck[class*=icheck-] {
            margin-top: 0 !important;
            margin-bottom: 0 !important;
        }
    </style>

    {!! Form::open(['url' => ['settings/update'], 'method' => 'patch']) !!}

    @foreach (['facebook', 'twitter', 'google'] as $social)
        @php
            $icons = ['facebook' => 'fab fa-facebook-f', 'twitter' => 'fab fa-twitter', 'google' => 'fab fa-google'];
            $colors = ['facebook' => '#1877F2', 'twitter' => '#1DA1F2', 'google' => '#EA4335'];
        @endphp
        <div class="card shadow-sm mb-3">
            {{-- Header --}}
            <div class="card-header border-bottom py-2 px-3">
                <div class="d-flex align-items-center justify-content-between w-100">
                    {{-- Left: icon + title --}}
                    <div class="d-flex align-items-center" style="gap:8px">
                        <span class="d-flex align-items-center justify-content-center rounded"
                            style="width:28px;height:28px;background:{{ $colors[$social] }};flex-shrink:0">
                            <i class="{{ $icons[$social] }} text-white" style="font-size:13px"></i>
                        </span>
                        <span style="font-size:14px;font-weight:600">{!! trans('lang.app_setting_' . $social) !!}</span>
                    </div>
                    {{-- Right: help text + checkbox --}}
                    <div class="d-flex align-items-center" style="gap:8px">
                        <small class="text-muted">{!! trans('lang.app_setting_enable_' . $social . '_help') !!}</small>
                        <div class="icheck-{{ setting('theme_color', 'primary') }} social-icheck mb-0" style="margin-top:0">
                            {!! Form::hidden('enable_' . $social, 0) !!}
                            {!! Form::checkbox('enable_' . $social, 1, setting('enable_' . $social, false), ['id' => 'enable_' . $social]) !!}
                            <label for="enable_{{ $social }}" class="mb-0" style="margin-top:0"></label>
                        </div>
                    </div>
                </div>
            </div>
            {{-- Body --}}
            <div class="card-body py-3 px-4">
                <div class="row">
                    <div class="col-12 col-md-6 mb-2">
                        <label class="text-muted mb-1" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">
                            {!! trans('lang.app_setting_' . $social . '_app_id') !!}
                        </label>
                        {!! Form::text($social . '_app_id', setting($social . '_app_id'), [
                            'class' => 'form-control form-control-sm',
                            'placeholder' => trans('lang.app_setting_' . $social . '_app_id_placeholder'),
                        ]) !!}
                        <small class="form-text text-muted">{!! trans('lang.app_setting_' . $social . '_app_id_help') !!}</small>
                    </div>
                    <div class="col-12 col-md-6 mb-2">
                        <label class="text-muted mb-1" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">
                            {!! trans('lang.app_setting_' . $social . '_app_secret') !!}
                        </label>
                        {!! Form::text($social . '_app_secret', setting($social . '_app_secret'), [
                            'class' => 'form-control form-control-sm',
                            'placeholder' => trans('lang.app_setting_' . $social . '_app_secret_placeholder'),
                        ]) !!}
                        <small class="form-text text-muted">{!! trans('lang.app_setting_' . $social . '_app_secret_help') !!}</small>
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    <div class="d-flex justify-content-end mt-2" style="gap:8px">
        <a href="{!! route('users.index') !!}" class="btn btn-default">
            <i class="fas fa-undo mr-1"></i>{{ trans('lang.cancel') }}
        </a>
        <button type="submit" class="btn bg-{{ setting('theme_color', 'primary') }} text-white">
            <i class="fas fa-save mr-1"></i>{{ trans('lang.save') }} {{ trans('lang.app_setting_social') }}
        </button>
    </div>

    {!! Form::close() !!}
@endsection
