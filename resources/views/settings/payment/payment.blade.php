@extends('layouts.settings.default')
@push('css_lib')
    <link rel="stylesheet" href="{{ asset('vendor/icheck-bootstrap/icheck-bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
@endpush
@section('settings_title', trans('lang.app_setting_payment'))
@section('settings_content')
    @include('flash::message')
    @include('adminlte-templates::common.errors')
    <style>
        .pay-icheck[class*=icheck-] {
            margin-top: 0 !important;
            margin-bottom: 0 !important;
        }
    </style>

    {!! Form::open(['url' => ['settings/update'], 'method' => 'patch']) !!}

    {{-- Tax --}}
    <div class="card shadow-sm mb-3">
        <div class="card-header border-bottom py-2 px-3">
            <div class="d-flex align-items-center" style="gap:8px">
                <i class="fas fa-percent" style="color:var(--primary)"></i>
                <span style="font-size:14px;font-weight:600">{!! trans('lang.app_setting_default_tax') !!}</span>
            </div>
        </div>
        <div class="card-body py-3 px-4">
            <div class="row">
                <div class="col-12 col-md-6">
                    <label class="text-muted mb-1" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">
                        {!! trans('lang.app_setting_default_tax') !!}
                    </label>
                    {!! Form::text('default_tax', setting('default_tax'), [
                        'class' => 'form-control form-control-sm',
                        'placeholder' => trans('lang.app_setting_default_tax_placeholder'),
                    ]) !!}
                    <small class="form-text text-muted">{!! trans('lang.app_setting_default_tax_help') !!}</small>
                </div>
            </div>
        </div>
    </div>

    {{-- Currency --}}
    <div class="card shadow-sm mb-3">
        <div class="card-header border-bottom py-2 px-3">
            <div class="d-flex align-items-center justify-content-between w-100">
                <div class="d-flex align-items-center" style="gap:8px">
                    <i class="fas fa-dollar-sign" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">{!! trans('lang.app_setting_default_currency') !!}</span>
                </div>
                @can('currencies.index')
                    <a href="{!! route('currencies.index') !!}" class="btn btn-sm btn-default">
                        <i class="fas fa-list mr-1"></i>{{ trans('lang.currency_table') }}
                    </a>
                @endcan
            </div>
        </div>
        <div class="card-body py-3 px-4">
            <div class="row">
                <div class="col-12 col-md-6 mb-3">
                    <label class="text-muted mb-1" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">
                        {{ trans('lang.app_setting_default_currency') }}
                    </label>
                    {!! Form::select('default_currency', $currencies, setting('default_currency_id', 1), [
                        'class' => 'select2 form-control form-control-sm',
                    ]) !!}
                    <small class="form-text text-muted">{{ trans('lang.app_setting_default_currency_help') }}</small>
                </div>
                <div class="col-12 col-md-6 mb-3">
                    <label class="text-muted mb-1" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">
                        {{ trans('lang.app_setting_currency_right') }}
                    </label>
                    <div class="d-flex align-items-center" style="gap:10px;margin-top:6px">
                        {!! Form::hidden('currency_right', 0) !!}
                        <div class="icheck-{{ setting('theme_color', 'primary') }} pay-icheck mb-0">
                            {!! Form::checkbox('currency_right', 1, setting('currency_right', false), ['id' => 'currency_right']) !!}
                            <label for="currency_right" class="mb-0">{!! trans('lang.app_setting_currency_right_help') !!}</label>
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
            <i class="fas fa-save mr-1"></i>{{ trans('lang.save') }} {{ trans('lang.app_setting_payment') }}
        </button>
    </div>

    {!! Form::close() !!}

@endsection
@push('scripts_lib')
    <script src="{{ asset('vendor/select2/js/select2.full.min.js') }}"></script>
@endpush
