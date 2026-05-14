@extends('layouts.settings.default')
@section('settings_title', trans('lang.tax'))
@section('settings_content')
    @include('flash::message')
    @include('adminlte-templates::common.errors')
    <div class="clearfix"></div>
    <div class="card">
        <div class="card-header">
            <ul class="nav w-100 d-flex flex-row align-items-center" style="gap:8px;flex-wrap:nowrap">
                <li class="nav-item d-flex align-items-center" style="gap:6px;margin-right:auto">
                    <i class="fas fa-coins" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">{{ trans('lang.tax_table') }}</span>
                </li>
                @can('taxes.create')
                    <li class="nav-item">
                        <a href="{{ route('taxes.create') }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> {{ trans('lang.tax_create') }}
                        </a>
                    </li>
                @endcan
                @include('layouts.right_toolbar', compact('dataTable'))
            </ul>
        </div>
        <div class="card-body">
            @include('settings.taxes.table')
            <div class="clearfix"></div>
        </div>
    </div>
@endsection
