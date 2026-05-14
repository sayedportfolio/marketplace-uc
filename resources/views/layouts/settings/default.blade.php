@extends('layouts.app')

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">
                        {{ trans('lang.setting') }}
                        <span class="ch-sep">|</span>
                        <small class="ch-sub">@yield('settings_title')</small>
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item">
                            <a href="{{ url('/') }}"><i
                                    class="fas fa-tachometer-alt mr-1"></i>{{ trans('lang.dashboard') }}</a>
                        </li>
                        <li class="breadcrumb-item active">@yield('settings_title')</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <div class="content" style="padding-bottom: 5rem;">
        <div class="clearfix"></div>
        @include('flash::message')
        <div class="clearfix"></div>
        <div class="row">
            <div class="col-md-3">
                @include('layouts.settings.menu')
            </div>
            <div class="col-md-9">
                @yield('settings_content')
            </div>
        </div>
    </div>
@endsection
