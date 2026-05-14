@extends('layouts.app')

@section('content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">{{ trans('lang.e_provider_plural') }}<span class="ch-sep">|</span><small
                            class="ch-sub">{{ trans('lang.e_provider_table') }}</small></h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}"><i
                                    class="fas fa-tachometer-alt mr-1"></i>{{ trans('lang.dashboard') }}</a></li>
                        <li class="breadcrumb-item active">{{ trans('lang.e_provider_plural') }}</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="content">
        <div class="clearfix"></div>
        @include('flash::message')

        <div class="row mb-3">
            <div class="col-sm-6 col-md-4 mb-3 mb-md-0">
                <a href="{{ route('eProviders.index') }}" style="text-decoration:none">
                    <div class="dcard dcard--success">
                        <div class="dcard__inner">
                            <div class="dcard__content">
                                <div class="dcard__num">{{ $approvedCount }}</div>
                                <div class="dcard__lbl">Approved Providers</div>
                            </div>
                            <div class="dcard__bg-icon"><i class="fas fa-check-circle"></i></div>
                        </div>
                        <div class="dcard__link">Current Page <i class="fas fa-arrow-right ml-1"></i></div>
                    </div>
                </a>
            </div>
            <div class="col-sm-6 col-md-4 mb-3 mb-md-0">
                <a href="{{ route('eProviders.pending') }}" style="text-decoration:none">
                    <div class="dcard dcard--warning">
                        <div class="dcard__inner">
                            <div class="dcard__content">
                                <div class="dcard__num">{{ $pendingCount }}</div>
                                <div class="dcard__lbl">Pending Providers</div>
                            </div>
                            <div class="dcard__bg-icon"><i class="fas fa-clock"></i></div>
                        </div>
                        <div class="dcard__link">View Pending <i class="fas fa-arrow-right ml-1"></i></div>
                    </div>
                </a>
            </div>
            <div class="col-sm-6 col-md-4 mb-3 mb-md-0">
                <a href="{{ route('eProviders.rejected') }}" style="text-decoration:none">
                    <div class="dcard dcard--info">
                        <div class="dcard__inner">
                            <div class="dcard__content">
                                <div class="dcard__num">{{ $rejectedCount }}</div>
                                <div class="dcard__lbl">Rejected Providers</div>
                            </div>
                            <div class="dcard__bg-icon"><i class="fas fa-times-circle"></i></div>
                        </div>
                        <div class="dcard__link">View Rejected <i class="fas fa-arrow-right ml-1"></i></div>
                    </div>
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center w-100">
                    <i class="fas fa-store mr-2" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">{{ trans('lang.e_provider_table') }}</span>
                    <div class="card-tools ml-auto d-flex align-items-center" style="gap:6px">
                        @can('eProviders.create')
                            <a href="{{ route('eProviders.create') }}" class="btn btn-primary btn-sm">
                                <i class="fas fa-plus"></i><span
                                    class="d-none d-lg-inline-block ml-1">{{ trans('lang.e_provider_create') }}</span>
                            </a>
                        @endcan
                        @include('layouts.right_toolbar', compact('dataTable'))
                    </div>
                </div>
            </div>
            <div class="card-body">
                @include('e_providers.table')
                <div class="clearfix"></div>
            </div>
        </div>
    </div>
@endsection
