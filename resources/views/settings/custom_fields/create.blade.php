@extends('layouts.settings.default')
@push('css_lib')
    <link rel="stylesheet" href="{{ asset('vendor/icheck-bootstrap/icheck-bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
@endpush
@section('settings_title', trans('lang.custom_field_create'))
@section('settings_content')
    @include('flash::message')
    <div class="card">
        <div class="card-header">
            <div class="d-flex align-items-center justify-content-between w-100">
                <div class="d-flex align-items-center" style="gap:8px">
                    <i class="fas fa-list-alt" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">{{ trans('lang.custom_field_create') }}</span>
                </div>
                <a href="{{ route('customFields.index') }}" class="btn btn-default btn-sm">
                    <i class="fas fa-list mr-1"></i>{{ trans('lang.custom_field_table') }}
                </a>
            </div>
        </div>
        <div class="card-body">
            {!! Form::open(['route' => 'customFields.store']) !!}
            <div class="row">
                @include('settings.custom_fields.fields')
            </div>
            {!! Form::close() !!}
            <div class="clearfix"></div>
        </div>
    </div>
    @include('layouts.media_modal')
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
