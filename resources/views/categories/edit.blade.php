@extends('layouts.app')
@push('css_lib')
    <link rel="stylesheet" href="{{ asset('vendor/icheck-bootstrap/icheck-bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/summernote/summernote-bs4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/dropzone/min/dropzone.min.css') }}">
@endpush
@section('content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">{{ trans('lang.category_plural') }}<span class="ch-sep">|</span><small
                            class="ch-sub">{{ trans('lang.category_edit') }}</small></h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}"><i
                                    class="fas fa-tachometer-alt mr-1"></i>{{ trans('lang.dashboard') }}</a></li>
                        <li class="breadcrumb-item"><a
                                href="{{ route('categories.index') }}">{{ trans('lang.category_plural') }}</a></li>
                        <li class="breadcrumb-item active">{{ trans('lang.category_edit') }}</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="content">
        <div class="clearfix"></div>
        @include('flash::message')
        @include('adminlte-templates::common.errors')
        <div class="clearfix"></div>

        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center justify-content-between w-100">
                    <div class="d-flex align-items-center" style="gap:8px">
                        <i class="fas fa-tags" style="color:var(--primary)"></i>
                        <span style="font-size:14px;font-weight:600">{{ trans('lang.category_edit') }}</span>
                    </div>
                    <div class="card-tools ml-auto d-flex align-items-center" style="gap:6px">
                        @can('categories.index')
                            <a href="{{ route('categories.index') }}" class="btn btn-default btn-sm">
                                <i class="fas fa-list mr-1"></i><span
                                    class="d-none d-lg-inline-block">{{ trans('lang.category_table') }}</span>
                            </a>
                        @endcan
                        @can('categories.create')
                            <a href="{{ route('categories.create') }}" class="btn btn-default btn-sm">
                                <i class="fas fa-plus mr-1"></i><span
                                    class="d-none d-lg-inline-block">{{ trans('lang.category_create') }}</span>
                            </a>
                        @endcan
                    </div>
                </div>
            </div>
            <div class="card-body">
                {!! Form::model($category, ['route' => ['categories.update', $category->id], 'method' => 'patch']) !!}
                <div class="row">
                    @include('categories.fields')
                </div>
                {!! Form::close() !!}
                <div class="clearfix"></div>
            </div>
        </div>
    </div>
    @include('layouts.media_modal')
@endsection
@push('scripts_lib')
    <script src="{{ asset('vendor/select2/js/select2.full.min.js') }}"></script>
    <script src="{{ asset('vendor/summernote/summernote.min.js') }}"></script>
    <script src="{{ asset('vendor/dropzone/min/dropzone.min.js') }}"></script>
    <script type="text/javascript">
        Dropzone.autoDiscover = false;
        var dropzoneFields = [];
    </script>
@endpush
