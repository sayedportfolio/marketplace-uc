@extends('layouts.app')

@section('content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">{{ trans('lang.e_service_review_plural') }}<span class="ch-sep">|</span><small
                            class="ch-sub">{{ trans('lang.e_service_review_desc') }}</small></h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}"><i
                                    class="fas fa-tachometer-alt mr-1"></i>{{ trans('lang.dashboard') }}</a></li>
                        <li class="breadcrumb-item active">{{ trans('lang.e_service_review_plural') }}</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="content">
        <div class="clearfix"></div>
        @include('flash::message')

        {{-- Filter Bar --}}
        <div class="card mb-3">
            <div class="card-body py-2">
                <form method="GET" action="{{ route('eServiceReviews.index') }}" class="form-inline"
                    style="gap:8px;flex-wrap:wrap">
                    <select name="filter_rate" class="form-control form-control-sm">
                        <option value="">All Ratings</option>
                        @for ($i = 5; $i >= 1; $i--)
                            <option value="{{ $i }}" {{ request('filter_rate') == $i ? 'selected' : '' }}>
                                {{ $i }} Star{{ $i > 1 ? 's' : '' }}
                            </option>
                        @endfor
                    </select>
                    <input type="date" name="filter_date_from" class="form-control form-control-sm"
                        placeholder="From date" value="{{ request('filter_date_from') }}">
                    <input type="date" name="filter_date_to" class="form-control form-control-sm" placeholder="To date"
                        value="{{ request('filter_date_to') }}">
                    <select name="filter_flagged" class="form-control form-control-sm">
                        <option value="">All Reviews</option>
                        <option value="1" {{ request('filter_flagged') == '1' ? 'selected' : '' }}>Flagged Only
                        </option>
                        <option value="0" {{ request('filter_flagged') == '0' ? 'selected' : '' }}>Not Flagged
                        </option>
                    </select>
                    <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-filter mr-1"></i>Filter</button>
                    <a href="{{ route('eServiceReviews.index') }}" class="btn btn-sm btn-default"><i
                            class="fas fa-times mr-1"></i>Clear</a>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center w-100">
                    <i class="fas fa-star mr-2" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">{{ trans('lang.e_service_review_table') }}</span>
                    <div class="card-tools ml-auto d-flex align-items-center" style="gap:6px">
                        @include('layouts.right_toolbar', compact('dataTable'))
                    </div>
                </div>
            </div>
            <div class="card-body">
                @include('e_service_reviews.table')
                <div class="clearfix"></div>
            </div>
        </div>
    </div>
@endsection
