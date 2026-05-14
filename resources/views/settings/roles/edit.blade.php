@extends('layouts.settings.default')
@push('css_lib')
    <link rel="stylesheet" href="{{ asset('vendor/icheck-bootstrap/icheck-bootstrap.min.css') }}">
@endpush
@section('settings_title', trans('lang.role_edit'))
@section('settings_content')
    @include('adminlte-templates::common.errors')
    <div class="card">
        <div class="card-header">
            <div class="d-flex align-items-center justify-content-between w-100">
                <div class="d-flex align-items-center" style="gap:8px">
                    <i class="fas fa-user-tag" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">{{ trans('lang.role_edit') }}</span>
                </div>
                <div class="d-flex" style="gap:8px">
                    <a href="{{ route('roles.index') }}" class="btn btn-default btn-sm">
                        <i class="fas fa-list mr-1"></i>{{ trans('lang.role_table') }}
                    </a>
                </div>
            </div>
        </div>
        <div class="card-body">
            {!! Form::model($role, ['route' => ['roles.update', $role->id], 'method' => 'patch']) !!}
            <div class="row">
                @include('settings.roles.fields')
            </div>
            {!! Form::close() !!}
            <div class="clearfix"></div>
        </div>
    </div>
@endsection
