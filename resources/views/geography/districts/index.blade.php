@extends('layouts.app')

@section('content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">Districts<span class="ch-sep">|</span><small class="ch-sub">Districts
                            Management</small></h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}"><i
                                    class="fas fa-tachometer-alt mr-1"></i>Dashboard</a></li>
                        <li class="breadcrumb-item active">Districts</li>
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
                    <i class="fas fa-map-marked-alt mr-2" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">Districts List</span>
                    <div class="card-tools ml-auto d-flex align-items-center" style="gap:6px">
                        @can('states.index')
                            <a href="{{ route('states.index') }}" class="btn btn-default btn-sm">
                                <i class="fas fa-map mr-1"></i><span class="d-none d-lg-inline-block">States</span>
                            </a>
                        @endcan
                        @can('cities.index')
                            <a href="{{ route('cities.index') }}" class="btn btn-default btn-sm">
                                <i class="fas fa-city mr-1"></i><span class="d-none d-lg-inline-block">Cities</span>
                            </a>
                        @endcan
                        @can('districts.create')
                            <a href="{{ route('districts.create') }}" class="btn btn-primary btn-sm">
                                <i class="fas fa-plus"></i><span class="d-none d-lg-inline-block ml-1">Add District</span>
                            </a>
                        @endcan
                        @include('layouts.right_toolbar', compact('dataTable'))
                    </div>
                </div>
            </div>
            <div class="card-body">
                @include('geography.districts.table')
                <div class="clearfix"></div>
            </div>
        </div>
    </div>
@endsection
