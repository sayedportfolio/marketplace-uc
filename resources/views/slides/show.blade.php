@extends('layouts.settings.default')
@section('settings_title', trans('lang.slide_plural'))
@section('settings_content')
    @include('flash::message')

    <div class="card" style="border:none;box-shadow:none;overflow:hidden">
        <div class="card-header" style="border-bottom:none">
            <div class="d-flex align-items-center w-100">
                <i class="fas fa-images mr-2" style="color:var(--primary)"></i>
                <span style="font-size:14px;font-weight:600">{{ trans('lang.slide_plural') }}</span>
                <div class="ml-auto d-flex align-items-center" style="gap:6px">
                    @can('slides.index')
                        <a href="{{ route('slides.index') }}" class="btn btn-default btn-sm">
                            <i class="fas fa-list"></i> {{ trans('lang.slide_table') }}
                        </a>
                    @endcan
                    @can('slides.edit')
                        <a href="{{ route('slides.edit', $slide->id) }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-edit"></i> {{ trans('lang.slide_edit') }}
                        </a>
                    @endcan
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            @include('slides.show_fields')
        </div>
    </div>
@endsection
