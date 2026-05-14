@extends('layouts.app')

@section('content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">{{ trans('lang.booking_plural') }}<span class="ch-sep">|</span><small
                            class="ch-sub">{{ trans('lang.booking_desc') }}</small></h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}"><i class="fas fa-tachometer-alt"></i>
                                {{ trans('lang.dashboard') }}</a></li>
                        <li class="breadcrumb-item"><a href="{!! route('bookings.index') !!}">{{ trans('lang.booking_plural') }}</a>
                        </li>
                        <li class="breadcrumb-item active">{{ trans('lang.booking') }}</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
    <div class="content">
        <div class="card">
            <div class="card-header d-print-none">
                <div class="d-flex align-items-center w-100">
                    <i class="fas fa-shopping-cart mr-2" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">{{ trans('lang.booking') }}</span>
                    <div class="card-tools ml-auto d-flex align-items-center" style="gap:6px">
                        <a href="{{ route('bookings.index') }}" class="btn btn-default btn-sm">
                            <i class="fas fa-list"></i> {{ trans('lang.booking_table') }}
                        </a>
                        <a href="#" id="printBooking" class="btn btn-default btn-sm">
                            <i class="fas fa-print"></i> {{ trans('lang.print') }}
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    @include('bookings.show_fields')
                </div>
                @include('eservice_bookings.table')
                <div class="row">
                    <div class="col-5 offset-7">
                        <div class="table-responsive table-light">
                            <table class="table">
                                <tbody>
                                    <tr>
                                        <th class="text-right">{{ trans('lang.booking_subtotal') }}</th>
                                        <td>{!! getPrice($subtotal) !!}</td>
                                    </tr>
                                    <tr>
                                        <th class="text-right">{{ trans('lang.booking_additional_fee') }}</th>
                                        <td>{!! getPrice($booking['additional_fee']) !!}</td>
                                    </tr>
                                    <tr>
                                        <th class="text-right">{{ trans('lang.booking_tax') }} ({!! $booking->tax !!}%)
                                        </th>
                                        <td>{!! getPrice($taxAmount) !!}</td>
                                    </tr>

                                    <tr>
                                        <th class="text-right">{{ trans('lang.booking_total') }}</th>
                                        <td>{!! getPrice($total) !!}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="clearfix"></div>
                <div class="row d-print-none">
                    <!-- Back Field -->
                    <div
                        class="form-group col-12 d-flex flex-column flex-md-row justify-content-md-end justify-content-sm-center border-top pt-4">
                        <a href="{!! route('bookings.index') !!}" class="btn btn-default"><i class="fas fa-undo"></i>
                            {{ trans('lang.back') }}</a>
                    </div>
                </div>
                <div class="clearfix"></div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script type="text/javascript">
        $("#printBooking").on("click", function() {
            window.print();
        });
    </script>
@endpush
