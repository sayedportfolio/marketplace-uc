@extends('layouts.settings.default')
@section('settings_title', trans('lang.custom_page_table'))
@section('settings_content')
    <div class="card">
        <div class="card-header">
            <ul class="nav w-100 d-flex flex-row align-items-center" style="gap:8px;flex-wrap:nowrap">
                <li class="nav-item d-flex align-items-center" style="gap:6px;margin-right:auto">
                    <i class="fas fa-file-alt" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">{{ trans('lang.custom_page_table') }}</span>
                </li>
                @can('customPages.create')
                    <li class="nav-item">
                        <a href="{{ route('customPages.create') }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> {{ trans('lang.custom_page_create') }}
                        </a>
                    </li>
                @endcan
                @include('layouts.right_toolbar', compact('dataTable'))
            </ul>
        </div>
        <div class="card-body">
            @include('settings.custom_pages.table')
            <div class="clearfix"></div>
        </div>
    </div>
@endsection
