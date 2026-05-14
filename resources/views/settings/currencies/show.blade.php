@extends('layouts.settings.default')
@section('settings_title', trans('lang.currency_detail', [], null) ?? trans('lang.currency'))
@section('settings_content')
    <div class="card shadow-sm">
        <div class="card-header border-bottom" style="padding:0.75rem 1.25rem">
            <div class="d-flex align-items-center justify-content-between w-100">
                <div class="d-flex align-items-center" style="gap:8px">
                    <i class="fas fa-dollar-sign" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">{{ trans('lang.currency') }}</span>
                </div>
                <div class="d-flex" style="gap:6px">
                    @can('currencies.edit')
                        <a href="{{ route('currencies.edit', $currency->id) }}" class="btn btn-sm btn-default">
                            <i class="fas fa-edit mr-1"></i>{{ trans('lang.currency_edit') }}
                        </a>
                    @endcan
                    <a href="{{ route('currencies.index') }}" class="btn btn-sm btn-default">
                        <i class="fas fa-arrow-left mr-1"></i>{{ trans('lang.currency_table') }}
                    </a>
                </div>
            </div>
        </div>
        <div class="card-body pt-4">
            @include('settings.currencies.show_fields')
        </div>
        <div class="card-footer bg-white border-top d-flex justify-content-end" style="gap:6px">
            <a href="{{ route('currencies.index') }}" class="btn btn-sm btn-default">
                <i class="fas fa-undo mr-1"></i>{{ trans('lang.back') }}
            </a>
        </div>
    </div>
@endsection
