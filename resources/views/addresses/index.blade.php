@extends('layouts.app')

@section('content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">{{ trans('lang.address_plural') }}<span class="ch-sep">|</span><small
                            class="ch-sub">{{ trans('lang.address_desc') }}</small></h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}"><i
                                    class="fas fa-tachometer-alt mr-1"></i>{{ trans('lang.dashboard') }}</a></li>
                        <li class="breadcrumb-item active">{{ trans('lang.address_plural') }}</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="content">
        <div class="clearfix"></div>
        @include('flash::message')

        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center w-100">
                    <i class="fas fa-map-marker-alt mr-2" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">{{ trans('lang.address_table') }}</span>
                    <div class="card-tools ml-auto d-flex align-items-center" style="gap:6px">
                        @can('addresses.create')
                            <a class="btn btn-primary btn-sm" href="{!! route('addresses.create') !!}">
                                <i class="fas fa-plus mr-1"></i>{{ trans('lang.address_create') }}
                            </a>
                        @endcan
                        @include('layouts.right_toolbar', compact('dataTable'))
                    </div>
                </div>
            </div>
            <div class="card-body">
                @include('addresses.table')
                <div class="clearfix"></div>
            </div>
        </div>
    </div>
@endsection
