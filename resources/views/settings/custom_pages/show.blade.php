@extends('layouts.app')

@section('content')
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-md-6">
                    <h1 class="m-0 text-dark">{{ trans('lang.custom_page_plural') }}
                        <small>{{ trans('lang.custom_page_desc') }}</small></h1>
                </div><!-- /.col -->
                <div class="col-md-6">
                    <ol class="breadcrumb bg-white float-sm-right rounded-pill px-4 py-2 d-none d-md-flex">
                        <li class="breadcrumb-item"><a href="{{ url('/') }}"><i class="fa fa-dashboard"></i>
                                {{ trans('lang.dashboard') }}</a></li>
                        <li class="breadcrumb-itema ctive"><a
                                href="{!! route('customPages.index') !!}">{{ trans('lang.custom_page_plural') }}</a>
                        </li>
                    </ol>
                </div><!-- /.col -->
            </div><!-- /.row -->
        </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->
    <div class="content">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center w-100">
                    <h5 class="mb-0"><i class="fas fa-file-alt mr-2"></i>{{ trans('lang.custom_page_create') }}</h5>
                    <div class="card-tools ml-auto">
                        <a href="{!! route('customPages.index') !!}" class="btn btn-sm btn-default"><i
                                class="fas fa-list mr-1"></i>{{ trans('lang.custom_page_table') }}</a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    @include('settings.custom_pages.show_fields')

                    <!-- Back Field -->
                    <div class="form-group col-12 text-md-right">
                        <a href="{!! route('customPages.index') !!}" class="btn btn-default"><i class="fa fa-undo"></i>
                            {{ trans('lang.back') }}</a>
                    </div>
                </div>
                <div class="clearfix"></div>
            </div>
        </div>
    </div>
@endsection
