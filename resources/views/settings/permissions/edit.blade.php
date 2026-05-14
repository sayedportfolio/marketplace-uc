@extends('layouts.settings.default')
@section('settings_title', trans('lang.permission_edit'))
@section('settings_content')
    @include('adminlte-templates::common.errors')
    <div class="card">
        <div class="card-header">
            <div class="d-flex align-items-center justify-content-between w-100">
                <div class="d-flex align-items-center" style="gap:8px">
                    <i class="fas fa-shield-alt" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">{{ trans('lang.permission_edit') }}</span>
                </div>
                <div class="d-flex" style="gap:8px">
                    <a href="{{ route('permissions.index') }}" class="btn btn-default btn-sm">
                        <i class="fas fa-list mr-1"></i>{{ trans('lang.permission_table') }}
                    </a>
                </div>
            </div>
        </div>
        <div class="card-body">
            {!! Form::model($permission, ['route' => ['permissions.update', $permission->id], 'method' => 'patch']) !!}
            <div class="row">
                @include('settings.permissions.fields')
            </div>
            {!! Form::close() !!}
            <div class="clearfix"></div>
        </div>
    </div>
@endsection
