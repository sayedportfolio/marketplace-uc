@extends('layouts.app')

@section('content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">{{trans('lang.availability_hour_plural') }}
                        <span class="ch-sep">|</span><small class="ch-sub">{{trans('lang.availability_hour_desc')}}</small></h1>
                </div><div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{url('/')}}"><i class="fas fa-tachometer-alt"></i> {{trans('lang.dashboard')}}</a></li>
                        <li class="breadcrumb-itema ctive"><a href="{!! route('availabilityHours.index') !!}">{{trans('lang.availability_hour_plural')}}</a>
                        </li>
                    </ol>
                </div></div></div></div>
    <div class="content">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center w-100">
                    <i class="fas fa-edit mr-2" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">Details</span>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                @include('availability_hours.show_fields')

                <!-- Back Field -->
                    <div class="form-group col-12 d-flex flex-column flex-md-row justify-content-md-end justify-content-sm-center border-top pt-4">
                        <a href="{!! route('availabilityHours.index') !!}" class="btn btn-default"><i class="fa fa-undo"></i> {{trans('lang.back')}}</a>
                    </div>
                </div>
                <div class="clearfix"></div>
            </div>
        </div>
    </div>
@endsection


