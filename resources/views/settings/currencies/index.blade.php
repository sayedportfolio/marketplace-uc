@extends('layouts.settings.default')
@push('css_lib')
    <link rel="stylesheet" href="{{ asset('vendor/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
@endpush
@section('settings_title', trans('lang.currency'))
@section('settings_content')
    @include('flash::message')
    @include('adminlte-templates::common.errors')
    <div class="clearfix"></div>
    <div class="card">
        <div class="card-header">
            <ul class="nav w-100 d-flex flex-row align-items-center" style="gap:8px;flex-wrap:nowrap">
                <li class="nav-item d-flex align-items-center" style="gap:6px;margin-right:auto">
                    <i class="fas fa-dollar-sign" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">{{ trans('lang.currency_table') }}</span>
                </li>
                @can('currencies.create')
                    <li class="nav-item">
                        <a href="{{ route('currencies.create') }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> {{ trans('lang.currency_create') }}
                        </a>
                    </li>
                @endcan
                @include('layouts.right_toolbar', compact('dataTable'))
            </ul>
        </div>
        <div class="card-body">
            @include('settings.currencies.table')
            <div class="clearfix"></div>
        </div>
    </div>
    @include('layouts.media_modal', ['collection' => null])
@endsection
@push('scripts_lib')
    <script src="{{ asset('vendor/select2/js/select2.full.min.js') }}"></script>
@endpush
