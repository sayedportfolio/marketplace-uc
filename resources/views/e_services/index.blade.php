@extends('layouts.app')

@section('content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">{{ trans('lang.e_service_plural') }}<span class="ch-sep">|</span><small
                            class="ch-sub">{{ trans('lang.e_service_desc') }}</small></h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}"><i
                                    class="fas fa-tachometer-alt mr-1"></i>{{ trans('lang.dashboard') }}</a></li>
                        <li class="breadcrumb-item active">{{ trans('lang.e_service_plural') }}</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="content">
        <div class="clearfix"></div>
        @include('flash::message')

        {{-- Filter Bar --}}
        <div class="card mb-3">
            <div class="card-body py-2">
                <form method="GET" action="{{ route('eServices.index') }}">
                    <div class="row no-gutters align-items-center" style="gap:6px 0">
                        <div class="col-auto pr-2">
                            <select name="filter_category" class="form-control form-control-sm">
                                <option value="">All Categories</option>
                                @foreach ($categories as $id => $name)
                                    <option value="{{ $id }}"
                                        {{ request('filter_category') == $id ? 'selected' : '' }}>{{ $name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @role('admin')
                            <div class="col-auto pr-2">
                                <select name="filter_provider" class="form-control form-control-sm">
                                    <option value="">All Providers</option>
                                    @foreach ($eProviders as $id => $name)
                                        <option value="{{ $id }}"
                                            {{ request('filter_provider') == $id ? 'selected' : '' }}>{{ $name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endrole
                        <div class="col-auto pr-2">
                            <select name="filter_available" class="form-control form-control-sm">
                                <option value="">All Status</option>
                                <option value="1" {{ request('filter_available') === '1' ? 'selected' : '' }}>
                                    Available</option>
                                <option value="0" {{ request('filter_available') === '0' ? 'selected' : '' }}>
                                    Unavailable</option>
                            </select>
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-sm btn-primary mr-1"><i
                                    class="fas fa-filter mr-1"></i>Filter</button>
                            <a href="{{ route('eServices.index') }}" class="btn btn-sm btn-default"><i
                                    class="fas fa-times mr-1"></i>Clear</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center w-100">
                    <i class="fas fa-concierge-bell mr-2" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">{{ trans('lang.e_service_table') }}</span>
                    <div class="card-tools ml-auto d-flex align-items-center" style="gap:6px">
                        @can('eServices.create')
                            <a href="{{ route('eServices.create') }}" class="btn btn-primary btn-sm">
                                <i class="fas fa-plus"></i> {{ trans('lang.e_service_create') }}
                            </a>
                        @endcan
                        @include('layouts.right_toolbar', compact('dataTable'))
                    </div>
                </div>
            </div>
            <div class="card-body">
                @include('e_services.table')
                <div class="clearfix"></div>
            </div>
        </div>
    </div>
@endsection
