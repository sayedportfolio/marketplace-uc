@extends('layouts.app')

@section('content')
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">{{ trans('lang.custom_field_plural') }}
                        <span class="ch-sep">|</span><small class="ch-sub">{{ trans('lang.custom_field_desc') }}</small>
                    </h1>
                </div><!-- /.col -->
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ url('/') }}"><i class="fas fa-tachometer-alt"></i>
                                {{ trans('lang.dashboard') }}</a></li>
                        <li class="breadcrumb-itema ctive"><a
                                href="{!! route('customFields.index') !!}">{{ trans('lang.custom_field_plural') }}</a>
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
                    <h5 class="mb-0"><i class="fas fa-sliders-h mr-2"></i>{{ trans('lang.custom_field_create') }}</h5>
                    <div class="card-tools ml-auto">
                        <a href="{!! route('customFields.index') !!}" class="btn btn-sm btn-default"><i
                                class="fas fa-list mr-1"></i>{{ trans('lang.custom_field_table') }}</a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    @include('custom_fields.show_fields')

                    <!-- Back Field -->
                    <div
                        class="form-group col-12 d-flex flex-column flex-md-row justify-content-md-end justify-content-sm-center border-top pt-4">
                        <a href="{!! route('customFields.index') !!}" class="btn btn-default"><i class="fas fa-undo"></i>
                            {{ trans('lang.back') }}</a>
                    </div>
                </div>
                <div class="clearfix"></div>
            </div>
        </div>
    </div>
@endsection
