@extends('layouts.settings.default')
@push('css_lib')
    <link rel="stylesheet" href="{{ asset('vendor/icheck-bootstrap/icheck-bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/summernote/summernote-bs4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/dropzone/min/dropzone.min.css') }}">
@endpush
@section('settings_title', trans('lang.user_edit'))
@section('settings_content')
    @include('flash::message')
    @include('adminlte-templates::common.errors')
    <div class="card shadow-sm">
        <div class="card-header border-bottom" style="padding:0.75rem 1.25rem">
            <div class="d-flex align-items-center justify-content-between w-100">
                <div class="d-flex align-items-center" style="gap:8px">
                    <i class="fas fa-user-edit" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">{{ trans('lang.user_edit') }}</span>
                </div>
                <div class="d-flex" style="gap:6px">
                    <a href="{!! route('users.show', $user->id) !!}" class="btn btn-sm btn-default">
                        <i class="fas fa-eye mr-1"></i>{{ trans('lang.user_detail') }}
                    </a>
                    <a href="{!! route('users.create') !!}" class="btn btn-sm btn-default">
                        <i class="fas fa-plus mr-1"></i>{{ trans('lang.user_create') }}
                    </a>
                    <a href="{!! route('users.index') !!}" class="btn btn-sm btn-default">
                        <i class="fas fa-arrow-left mr-1"></i>{{ trans('lang.user_table') }}
                    </a>
                </div>
            </div>
        </div>
        <div class="card-body pt-4">
            {!! Form::model($user, ['route' => ['users.update', $user->id], 'method' => 'patch']) !!}
            <div class="row">
                @include('settings.users.fields')
            </div>
            {!! Form::close() !!}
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
