@extends('layouts.app')

@section('content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">{{ trans('lang.category_plural') }}<span class="ch-sep">|</span><small
                            class="ch-sub">{{ trans('lang.category_desc') }}</small></h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}"><i
                                    class="fas fa-tachometer-alt mr-1"></i>{{ trans('lang.dashboard') }}</a></li>
                        <li class="breadcrumb-item"><a
                                href="{{ route('categories.index') }}">{{ trans('lang.category_plural') }}</a></li>
                        <li class="breadcrumb-item active">{{ trans('lang.category_desc') }}</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="content">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center w-100">
                    <i class="fas fa-tags mr-2" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">{{ trans('lang.category_desc') }}</span>
                    <div class="card-tools ml-auto d-flex align-items-center" style="gap:6px">
                        <a href="{{ route('categories.index') }}" class="btn btn-default btn-sm">
                            <i class="fas fa-list"></i> {{ trans('lang.category_table') }}
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    @include('categories.show_fields')
                    <div class="form-group col-12 d-flex justify-content-md-end border-top pt-4">
                        <a href="{{ route('categories.index') }}" class="btn btn-default">
                            <i class="fa fa-undo"></i> {{ trans('lang.back') }}
                        </a>
                    </div>
                </div>
                <div class="clearfix"></div>
            </div>
        </div>
    </div>
@endsection
