@extends('layouts.app')
@push('css_lib')
@endpush
@section('content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">{{trans('lang.faq_category_plural')}}
                        <span class="ch-sep">|</span><small class="ch-sub">{{trans('lang.faq_category_desc')}}</small>
                    </h1>
                </div><div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{url('/dashboard')}}"><i class="fas fa-tachometer-alt"></i> {{trans('lang.dashboard')}}</a></li>
                        <li class="breadcrumb-item"><a href="{!! route('faqCategories.index') !!}">{{trans('lang.faq_category_plural')}}</a>
                        </li>
                        <li class="breadcrumb-item active">{{trans('lang.faq_category_edit')}}</li>
                    </ol>
                </div></div></div></div>
    <div class="content">
        <div class="clearfix"></div>
        @include('flash::message')
        @include('adminlte-templates::common.errors')
        <div class="clearfix"></div>
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center w-100">
                    <i class="fas fa-edit mr-2" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">{{trans('lang.faq_category_edit')}}</span>
                </div>
            </div>
            <div class="card-body">
                {!! Form::model($faqCategory, ['route' => ['faqCategories.update', $faqCategory->id], 'method' => 'patch']) !!}
                <div class="row">
                    @include('faq_categories.fields')
                </div>
                {!! Form::close() !!}
                <div class="clearfix"></div>
            </div>
        </div>
    </div>
@endsection
@push('scripts_lib')
@endpush


