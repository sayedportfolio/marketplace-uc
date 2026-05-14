@extends('layouts.app')

@section('content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">{{trans('lang.experience_plural')}} <span class="ch-sep">|</span><small class="ch-sub">|</small> <small>{{trans('lang.experience_desc')}}</small>
                    </h1>
                </div><div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{url('/dashboard')}}"><i class="fas fa-tachometer-alt"></i> {{trans('lang.dashboard')}}</a></li>
                        <li class="breadcrumb-item"><a href="{!! route('experiences.index') !!}">{{trans('lang.experience_plural')}}</a>
                        </li>
                        <li class="breadcrumb-item active">{{trans('lang.experience_edit')}}</li>
                    </ol>
                </div></div></div></div>
    <div class="content">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center w-100">
                    <i class="fas fa-edit mr-2" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">{{trans('lang.experience_edit')}}</span>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    @include('experiences.show_fields')
                </div>
                <div class="clearfix"></div>
            </div>
            <div class="card-footer text-right">
                <a href="{!! route('experiences.index') !!}" class="btn btn-default"><i class="fa fa-undo"></i> {{trans('lang.back')}}</a>
            </div>
        </div>
    </div>
@endsection


