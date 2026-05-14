@extends('layouts.settings.default')
@section('css_custom')
    <link rel="stylesheet" href="{{ asset('vendor/summernote/summernote-bs4.min.css') }}">
    <style>
        .note-editor.note-frame {
            border-radius: 4px;
        }

        .note-editor.note-frame .note-toolbar {
            border-radius: 4px 4px 0 0;
        }
    </style>
@endsection
@push('css_lib')
    <link rel="stylesheet" href="{{ asset('vendor/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/icheck-bootstrap/icheck-bootstrap.min.css') }}">
@endpush
@section('settings_title', trans('lang.custom_page_edit'))
@section('settings_content')
    @include('flash::message')
    @include('adminlte-templates::common.errors')
    <div class="card">
        <div class="card-header">
            <div class="d-flex align-items-center justify-content-between w-100">
                <div class="d-flex align-items-center" style="gap:8px">
                    <i class="fas fa-file-alt" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">{{ trans('lang.custom_page_edit') }}</span>
                </div>
                <div class="d-flex" style="gap:8px">
                    @can('customPages.index')
                        <a href="{{ route('customPages.index') }}" class="btn btn-default btn-sm">
                            <i class="fas fa-list mr-1"></i>{{ trans('lang.custom_page_table') }}
                        </a>
                    @endcan
                    @can('customPages.create')
                        <a href="{{ route('customPages.create') }}" class="btn btn-default btn-sm">
                            <i class="fas fa-plus mr-1"></i>{{ trans('lang.custom_page_create') }}
                        </a>
                    @endcan
                </div>
            </div>
        </div>
        <div class="card-body">
            {!! Form::model($customPage, ['route' => ['customPages.update', $customPage->id], 'method' => 'patch']) !!}
            <div class="row">
                @include('settings.custom_pages.fields')
            </div>
            {!! Form::close() !!}
        </div>
    </div>
    @include('layouts.media_modal', ['collection' => null])
@endsection
@push('scripts_lib')
    <script src="{{ asset('vendor/select2/js/select2.full.min.js') }}"></script>
    <script src="{{ asset('vendor/summernote/summernote-bs4.min.js') }}"></script>
@endpush
