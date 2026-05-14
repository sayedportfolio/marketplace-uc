@extends('layouts.settings.default')
@push('css_lib')
    <link rel="stylesheet" href="{{ asset('vendor/icheck-bootstrap/icheck-bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/summernote/summernote-bs4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/dropzone/min/dropzone.min.css') }}">
@endpush
@section('settings_title', trans('lang.currency'))
@section('settings_content')
    @include('flash::message')
    @include('adminlte-templates::common.errors')
    <div class="clearfix"></div>
    <div class="card">
        <div class="card-header">
            <div class="d-flex align-items-center justify-content-between w-100">
                <div class="d-flex align-items-center" style="gap:8px">
                    <i class="fas fa-dollar-sign" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">{{ trans('lang.currency_edit') }}</span>
                </div>
                <div class="d-flex" style="gap:8px">
                    @can('currencies.index')
                        <a href="{{ route('currencies.index') }}" class="btn btn-default btn-sm">
                            <i class="fas fa-list mr-1"></i>{{ trans('lang.currency_table') }}
                        </a>
                    @endcan
                    @can('currencies.create')
                        <a href="{{ route('currencies.create') }}" class="btn btn-default btn-sm">
                            <i class="fas fa-plus mr-1"></i>{{ trans('lang.currency_create') }}
                        </a>
                    @endcan
                </div>
            </div>
        </div>
        <div class="card-body">
            {!! Form::model($currency, ['route' => ['currencies.update', $currency->id], 'method' => 'patch']) !!}
            <div class="row">
                @include('settings.currencies.fields')
            </div>
            {!! Form::close() !!}
            <div class="clearfix"></div>
        </div>
    </div>
    @include('layouts.media_modal', ['collection' => null])
@endsection
@push('scripts_lib')
    <script src="{{ asset('vendor/select2/js/select2.full.min.js') }}"></script>
    <script src="{{ asset('vendor/summernote/summernote.min.js') }}"></script>
    <script src="{{ asset('vendor/dropzone/min/dropzone.min.js') }}"></script>
    <script>
        Dropzone.autoDiscover = false;
        var dropzoneFields = [];
    </script>
@endpush
