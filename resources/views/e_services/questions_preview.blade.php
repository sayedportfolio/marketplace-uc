@extends('layouts.app')

@section('content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">{{ trans('lang.service_wizard_preview') }}<span class="ch-sep">|</span><small
                            class="ch-sub">{{ $eService->name }}</small></h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}"><i
                                    class="fas fa-tachometer-alt mr-1"></i>{{ trans('lang.dashboard') }}</a></li>
                        <li class="breadcrumb-item"><a
                                href="{!! route('eServices.index') !!}">{{ trans('lang.e_service_plural') }}</a></li>
                        <li class="breadcrumb-item"><a
                                href="{!! route('eServices.questions', $eService->id) !!}">{{ trans('lang.service_questions') }}</a></li>
                        <li class="breadcrumb-item active">{{ trans('lang.preview') }}</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="content">
        <div class="clearfix"></div>

        <div class="row justify-content-center">
            <div class="col-md-7">

                {{-- Main wizard card --}}
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex align-items-center justify-content-between w-100">
                            <div class="d-flex align-items-center" style="gap:8px">
                                <i class="fas fa-clipboard-list" style="color:var(--primary)"></i>
                                <span style="font-size:14px;font-weight:600">{{ trans('lang.service_wizard') }}</span>
                            </div>
                            <div class="card-tools ml-auto d-flex align-items-center" style="gap:6px">
                                <a href="{{ route('eServices.questions', $eService->id) }}" class="btn btn-default btn-sm">
                                    <i class="fas fa-arrow-left mr-1"></i><span
                                        class="d-none d-lg-inline-block">{{ trans('lang.back') }}</span>
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">

                        <div class="alert alert-info mb-4">
                            <i class="fas fa-info-circle mr-1"></i> {{ trans('lang.preview_mode_notice') }}
                        </div>

                        @if ($questions->isEmpty())
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle mr-1"></i>
                                {{ trans('lang.no_questions_configured') }}
                            </div>
                        @else
                            <form id="previewForm">

                                {{-- Service header --}}
                                <div class="mb-4 pb-3 border-bottom">
                                    <h6 class="form-section-title mb-1">
                                        <i class="fas fa-concierge-bell mr-2"></i>{{ strtoupper($eService->name) }}
                                    </h6>
                                    @if ($eService->description)
                                        <p class="text-muted mb-0" style="font-size:13px">
                                            {{ strip_tags($eService->description) }}</p>
                                    @endif
                                </div>

                                {{-- Questions --}}
                                @foreach ($questions as $index => $question)
                                    <div class="form-group mb-4 question-block" data-id="{{ $question->id }}">
                                        <label class="form-label font-weight-600">
                                            {{ $index + 1 }}. {{ $question->question }}
                                            @if ($question->required)
                                                <span class="text-danger">*</span>
                                            @endif
                                        </label>
                                        @if ($question->description)
                                            <small class="d-block text-muted mb-1">{{ $question->description }}</small>
                                        @endif

                                        @if ($question->type === 'text')
                                            <input type="text" class="form-control"
                                                placeholder="{{ $question->placeholder_text ?: trans('lang.enter_your_answer') }}"
                                                {{ $question->required ? 'required' : '' }}>
                                        @elseif ($question->type === 'number')
                                            <input type="number" class="form-control"
                                                placeholder="{{ $question->placeholder_text ?: trans('lang.enter_number') }}"
                                                {{ $question->required ? 'required' : '' }}>
                                        @elseif ($question->type === 'select')
                                            <select class="form-control" {{ $question->required ? 'required' : '' }}>
                                                <option value="">{{ trans('lang.select_option') }}</option>
                                                @if (is_array($question->options))
                                                    @foreach ($question->options as $option)
                                                        @php
                                                            $label = is_array($option) ? $option['label'] : $option;
                                                            $price =
                                                                is_array($option) && isset($option['price_impact'])
                                                                    ? $option['price_impact']
                                                                    : 0;
                                                        @endphp
                                                        <option value="{{ $label }}">
                                                            {{ $label }}{{ $question->pricing_impact && $price != 0 ? ' (' . ($price > 0 ? '+' : '') . '$' . number_format($price, 2) . ')' : '' }}
                                                        </option>
                                                    @endforeach
                                                @endif
                                            </select>
                                        @elseif ($question->type === 'multiselect')
                                            <select class="form-control" multiple
                                                {{ $question->required ? 'required' : '' }}>
                                                @if (is_array($question->options))
                                                    @foreach ($question->options as $option)
                                                        @php
                                                            $label = is_array($option) ? $option['label'] : $option;
                                                            $price =
                                                                is_array($option) && isset($option['price_impact'])
                                                                    ? $option['price_impact']
                                                                    : 0;
                                                        @endphp
                                                        <option value="{{ $label }}">
                                                            {{ $label }}{{ $question->pricing_impact && $price != 0 ? ' (' . ($price > 0 ? '+' : '') . '$' . number_format($price, 2) . ')' : '' }}
                                                        </option>
                                                    @endforeach
                                                @endif
                                            </select>
                                            <small
                                                class="form-text text-muted">{{ trans('lang.hold_ctrl_for_multiple') }}</small>
                                        @elseif ($question->type === 'radio')
                                            <div class="option-list mt-1">
                                                @if (is_array($question->options))
                                                    @foreach ($question->options as $i => $option)
                                                        @php
                                                            $label = is_array($option) ? $option['label'] : $option;
                                                            $price =
                                                                is_array($option) && isset($option['price_impact'])
                                                                    ? $option['price_impact']
                                                                    : 0;
                                                        @endphp
                                                        <div class="option-item d-flex align-items-center"
                                                            style="gap:10px;padding:6px 0;border-bottom:1px solid #f0f0f0">
                                                            <input type="radio"
                                                                id="q{{ $question->id }}_{{ $i }}"
                                                                name="question_{{ $question->id }}"
                                                                value="{{ $label }}"
                                                                {{ $question->required ? 'required' : '' }}>
                                                            <label for="q{{ $question->id }}_{{ $i }}"
                                                                class="mb-0" style="cursor:pointer;flex:1">
                                                                {{ $label }}
                                                            </label>
                                                            @if ($question->pricing_impact && $price != 0)
                                                                <span
                                                                    class="badge badge-success">{{ $price > 0 ? '+' : '' }}${{ number_format($price, 2) }}</span>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                @endif
                                            </div>
                                        @elseif ($question->type === 'checkbox')
                                            <div class="option-list mt-1">
                                                @if (is_array($question->options))
                                                    @foreach ($question->options as $i => $option)
                                                        @php
                                                            $label = is_array($option) ? $option['label'] : $option;
                                                            $price =
                                                                is_array($option) && isset($option['price_impact'])
                                                                    ? $option['price_impact']
                                                                    : 0;
                                                        @endphp
                                                        <div class="option-item d-flex align-items-center"
                                                            style="gap:10px;padding:6px 0;border-bottom:1px solid #f0f0f0">
                                                            <input type="checkbox"
                                                                id="q{{ $question->id }}_{{ $i }}"
                                                                name="question_{{ $question->id }}[]"
                                                                value="{{ $label }}"
                                                                {{ $question->required ? 'required' : '' }}>
                                                            <label for="q{{ $question->id }}_{{ $i }}"
                                                                class="mb-0" style="cursor:pointer;flex:1">
                                                                {{ $label }}
                                                            </label>
                                                            @if ($question->pricing_impact && $price != 0)
                                                                <span
                                                                    class="badge badge-success">{{ $price > 0 ? '+' : '' }}${{ number_format($price, 2) }}</span>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                @endforeach

                                {{-- Submit --}}
                                <div class="border-top pt-4 mt-2">
                                    <button type="button" class="btn btn-primary btn-block" disabled>
                                        <i class="fas fa-check mr-1"></i>{{ trans('lang.submit_booking') }}
                                    </button>
                                    <small
                                        class="d-block text-muted text-center mt-2">{{ trans('lang.preview_mode_submit_disabled') }}</small>
                                </div>

                            </form>
                        @endif
                    </div>
                </div>

                {{-- Preview Info Card --}}
                <div class="card mt-3">
                    <div class="card-header">
                        <div class="d-flex align-items-center" style="gap:8px">
                            <i class="fas fa-info-circle" style="color:var(--primary)"></i>
                            <span style="font-size:13px;font-weight:600">{{ trans('lang.preview_information') }}</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <ul class="mb-0" style="font-size:13px">
                            <li>{{ trans('lang.preview_info_1') }}</li>
                            <li>{{ trans('lang.preview_info_2') }}</li>
                            <li>{{ trans('lang.preview_info_3') }}</li>
                            <li>{{ trans('lang.preview_info_4') }}</li>
                        </ul>
                    </div>
                </div>

            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function() {
            $('input[required], select[required]').on('blur', function() {
                $(this).toggleClass('is-invalid', $(this).val() === '');
            });
            $('#previewForm').on('submit', function(e) {
                e.preventDefault();
            });
        });
    </script>
@endpush
