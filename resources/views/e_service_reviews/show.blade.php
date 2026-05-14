@extends('layouts.app')

@section('content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="m-0 text-dark">{{trans('lang.e_service_review_plural')}} <small>{{trans('lang.e_service_review_desc')}}</small></h1>
                </div><div class="col-md-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{url('/')}}"><i class="fa fa-dashboard"></i> {{trans('lang.dashboard')}}</a></li>
                        <li class="breadcrumb-itema ctive"><a href="{!! route('eServiceReviews.index') !!}">{{trans('lang.e_service_review_plural')}}</a>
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
                @include('e_service_reviews.show_fields')

                <!-- Back Field -->
                    <div class="form-group col-12 text-md-right">
                        <a href="{!! route('eServiceReviews.index') !!}" class="btn btn-default"><i class="fa fa-undo"></i> {{trans('lang.back')}}</a>
                    </div>
                </div>
                <div class="clearfix"></div>
            </div>
        </div>
    </div>
@endsection


