@extends('layouts.app')

@section('content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">{{ trans('lang.coupon_plural') }}<span class="ch-sep">|</span><small
                            class="ch-sub">{{ trans('lang.coupon_desc') }}</small></h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}"><i
                                    class="fas fa-tachometer-alt mr-1"></i>{{ trans('lang.dashboard') }}</a></li>
                        <li class="breadcrumb-item active">{{ trans('lang.coupon_plural') }}</li>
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
                    <i class="fas fa-ticket-alt mr-2" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">{{ trans('lang.coupon_table') }}</span>
                    <div class="card-tools ml-auto d-flex align-items-center" style="gap:6px">
                        @can('coupons.create')
                            <a href="{{ route('coupons.create') }}" class="btn btn-primary btn-sm">
                                <i class="fas fa-plus"></i> {{ trans('lang.coupon_create') }}
                            </a>
                        @endcan
                        @include('layouts.right_toolbar', compact('dataTable'))
                    </div>
                </div>
            </div>
            <div class="card-body">
                @include('coupons.table')
                <div class="clearfix"></div>
            </div>
        </div>
    </div>
@endsection
