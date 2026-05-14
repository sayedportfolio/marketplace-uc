@extends('layouts.app')
@push('css_lib')
    <link rel="stylesheet" href="{{ asset('vendor/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
@endpush
@section('content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">{{ trans('lang.e_service_review_plural') }}
                        <span class="ch-sep">|</span>
                        <small class="ch-sub">{{ trans('lang.e_service_review_edit') }}</small>
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item">
                            <a href="{{ url('/dashboard') }}"><i
                                    class="fas fa-tachometer-alt mr-1"></i>{{ trans('lang.dashboard') }}</a>
                        </li>
                        <li class="breadcrumb-item">
                            <a href="{{ route('eServiceReviews.index') }}">{{ trans('lang.e_service_review_plural') }}</a>
                        </li>
                        <li class="breadcrumb-item active">{{ trans('lang.e_service_review_edit') }}</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="content">
        @include('flash::message')
        @include('adminlte-templates::common.errors')

        {!! Form::model($eServiceReview, [
            'route' => ['eServiceReviews.update', $eServiceReview->id],
            'method' => 'patch',
        ]) !!}

        <div class="row">
            <!-- Left Column -->
            <div class="col-lg-8">
                <!-- Review Card -->
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex align-items-center" style="gap:8px">
                            <i class="fas fa-star" style="color:var(--primary)"></i>
                            <span style="font-size:13px;font-weight:600">{{ trans('lang.e_service_review_review') }}</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Star Rating -->
                        <div class="form-group">
                            <label class="form-label">{{ trans('lang.e_service_review_rate') }} <span
                                    class="text-danger">*</span></label>
                            <div class="star-rating-wrapper mb-1">
                                @for ($i = 1; $i <= 5; $i++)
                                    <i class="star-icon fas fa-star fa-2x" data-value="{{ $i }}"
                                        style="cursor:pointer; color:{{ $eServiceReview->rate >= $i ? '#f6c23e' : '#dee2e6' }}; transition:color .15s"></i>
                                @endfor
                                <span class="ml-2 text-muted" id="rateLabel" style="font-size:13px">
                                    {{ $eServiceReview->rate }}/5
                                </span>
                            </div>
                            {!! Form::hidden('rate', $eServiceReview->rate, ['id' => 'rateInput']) !!}
                            <small class="form-text text-muted">{{ trans('lang.e_service_review_rate_help') }}</small>
                        </div>

                        <!-- Review Text -->
                        <div class="form-group mb-0">
                            <label class="form-label">{{ trans('lang.e_service_review_review') }}</label>
                            {!! Form::textarea('review', null, [
                                'class' => 'form-control',
                                'rows' => 5,
                                'placeholder' => trans('lang.e_service_review_review_placeholder'),
                            ]) !!}
                            <small class="form-text text-muted">{{ trans('lang.e_service_review_review_help') }}</small>
                        </div>
                    </div>
                </div>

                @if ($customFields)
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex align-items-center" style="gap:8px">
                                <i class="fas fa-puzzle-piece" style="color:var(--primary)"></i>
                                <span style="font-size:13px;font-weight:600">{{ trans('lang.custom_field_plural') }}</span>
                            </div>
                        </div>
                        <div class="card-body">
                            {!! $customFields !!}
                        </div>
                    </div>
                @endif
            </div>

            <!-- Right Column -->
            <div class="col-lg-4">
                <!-- Meta Card -->
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex align-items-center" style="gap:8px">
                            <i class="fas fa-info-circle" style="color:var(--primary)"></i>
                            <span style="font-size:13px;font-weight:600">{{ trans('lang.details') }}</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- User -->
                        <div class="form-group">
                            <label class="form-label">{{ trans('lang.e_service_review_user_id') }}</label>
                            {!! Form::select('user_id', $user, null, ['class' => 'select2 form-control']) !!}
                            <small class="form-text text-muted">{{ trans('lang.e_service_review_user_id_help') }}</small>
                        </div>

                        <!-- Service -->
                        <div class="form-group mb-0">
                            <label class="form-label">{{ trans('lang.e_service_review_e_service_id') }}</label>
                            {!! Form::select('e_service_id', $eService, null, ['class' => 'select2 form-control']) !!}
                            <small
                                class="form-text text-muted">{{ trans('lang.e_service_review_e_service_id_help') }}</small>
                        </div>
                    </div>
                </div>

                <!-- Actions Card -->
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex" style="gap:8px">
                            <button type="submit" class="btn bg-{{ setting('theme_color') }} flex-fill">
                                <i class="fas fa-save mr-1"></i>{{ trans('lang.save') }}
                            </button>
                            <a href="{{ route('eServiceReviews.index') }}" class="btn btn-default flex-fill">
                                <i class="fas fa-undo mr-1"></i>{{ trans('lang.cancel') }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {!! Form::close() !!}
    </div>
@endsection

@push('scripts_lib')
    <script src="{{ asset('vendor/select2/js/select2.full.min.js') }}"></script>
    <script>
        $(function() {
            $('.select2').select2({
                theme: 'bootstrap4'
            });

            // Star rating interaction
            var $stars = $('.star-icon');
            var $input = $('#rateInput');
            var $label = $('#rateLabel');

            $stars.on('mouseenter', function() {
                var val = $(this).data('value');
                $stars.each(function() {
                    $(this).css('color', $(this).data('value') <= val ? '#f6c23e' : '#dee2e6');
                });
            }).on('mouseleave', function() {
                var current = parseInt($input.val()) || 0;
                $stars.each(function() {
                    $(this).css('color', $(this).data('value') <= current ? '#f6c23e' : '#dee2e6');
                });
            }).on('click', function() {
                var val = $(this).data('value');
                $input.val(val);
                $label.text(val + '/5');
                $stars.each(function() {
                    $(this).css('color', $(this).data('value') <= val ? '#f6c23e' : '#dee2e6');
                });
            });
        });
    </script>
@endpush
