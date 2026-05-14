@extends('layouts.settings.default')
@push('css_lib')
    <!-- iCheck -->
    <link rel="stylesheet" href="{{ asset('vendor/icheck-bootstrap/icheck-bootstrap.min.css') }}">
    <!-- select2 -->
    <link rel="stylesheet" href="{{ asset('vendor/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
    <!-- bootstrap wysihtml5 - text editor -->
    <link rel="stylesheet" href="{{ asset('vendor/summernote/summernote-bs4.min.css') }}">
    {{-- dropzone --}}
    <link rel="stylesheet" href="{{ asset('vendor/dropzone/min/dropzone.min.css') }}">
@endpush
@section('settings_title', trans('lang.user_table'))
@section('settings_content')
    @include('flash::message')
    @include('adminlte-templates::common.errors')
    <div class="clearfix"></div>
    <div class="card">
        <div class="card-header">
            <div class="d-flex align-items-center w-100">
                <h5 class="mb-0"><i class="fas fa-envelope mr-2"></i>{{ trans('lang.app_setting_sparkpost') }}@if (setting('mail_driver') === 'sparkpost')
                        <span class="badge badge-success ml-2">{{ trans('lang.active') }}</span>
                    @endif
                </h5>
                <div class="card-tools ml-auto d-flex align-items-center">
                    <a href="{!! url('settings/mail/smtp') !!}" class="btn btn-sm btn-default mr-1"><i
                            class="fas fa-envelope mr-1"></i>{{ trans('lang.app_setting_smtp') }}@if (setting('mail_driver') === 'smtp')
                            <span class="badge badge-success ml-1">{{ trans('lang.active') }}</span>
                        @endif
                    </a>
                    <a href="{!! url('settings/mail/mailgun') !!}" class="btn btn-sm btn-default mr-1"><i
                            class="fas fa-envelope mr-1"></i>{{ trans('lang.app_setting_mailgun') }}@if (setting('mail_driver') === 'mailgun')
                            <span class="badge badge-success ml-1">{{ trans('lang.active') }}</span>
                        @endif
                    </a>
                    <a href="{!! url('settings/mail/sparkpost') !!}" class="btn btn-sm btn-primary"><i
                            class="fas fa-envelope mr-1"></i>{{ trans('lang.app_setting_sparkpost') }}</a>
                </div>
            </div>
        </div>
        <div class="card-body">
            {!! Form::open(['url' => ['settings/update'], 'method' => 'patch']) !!}
            <div class="row">
                <div style="flex: 70%;max-width: 70%;padding: 0 4px;" class="column">
                    {!! Form::hidden('mail_driver', 'sparkpost') !!}
                    <!-- sparkpost_secret Field -->
                    <div class="form-group align-items-baseline d-flex flex-column flex-md-row">
                        {!! Form::label('sparkpost_secret', trans('lang.app_setting_sparkpost_secret'), [
                            'class' => 'col-4 control-label text-right',
                        ]) !!}
                        <div class="col-8">
                            {!! Form::text('sparkpost_secret', setting('sparkpost_secret'), [
                                'class' => 'form-control',
                                'placeholder' => trans('lang.app_setting_sparkpost_secret_placeholder'),
                            ]) !!}
                            <div class="form-text text-muted">
                                {!! trans('lang.app_setting_sparkpost_secret_help') !!}
                            </div>
                        </div>
                    </div>
                    <!-- sparkpost_options_endpoint Field -->
                    <div class="form-group align-items-baseline d-flex flex-column flex-md-row">
                        {!! Form::label('sparkpost_options_endpoint', trans('lang.app_setting_sparkpost_options_endpoint'), [
                            'class' => 'col-4 control-label text-right',
                        ]) !!}
                        <div class="col-8">
                            {!! Form::text('sparkpost_options_endpoint', setting('sparkpost_options_endpoint'), [
                                'class' => 'form-control',
                                'placeholder' => trans('lang.app_setting_sparkpost_options_endpoint_placeholder'),
                            ]) !!}
                            <div class="form-text text-muted">
                                {!! trans('lang.app_setting_sparkpost_options_endpoint_help') !!}
                            </div>
                        </div>
                    </div>
                </div>
                <div style="flex: 30%;max-width: 30%;padding: 0 4px;" class="column">
                    <!-- TODO explain mailgun here-->
                </div>
                <!-- Submit Field -->
                <div class="form-group mt-4 col-12 text-right">
                    <button type="submit"
                        class="btn bg-{{ setting('theme_color') }} mx-md-3 my-lg-0 my-xl-0 my-md-0 my-2">
                        <i class="fas fa-save"></i> {{ trans('lang.save') }}
                        {{ trans('lang.app_setting_sparkpost') }}</button>
                    <a href="{!! route('users.index') !!}" class="btn btn-default"><i class="fas fa-undo"></i>
                        {{ trans('lang.cancel') }}</a>
                </div>

            </div>
            {!! Form::close() !!}
            <div class="clearfix"></div>
        </div>
    </div>
    @include('layouts.media_modal', ['collection' => null])
@endsection
@push('scripts_lib')
    <!-- iCheck -->

    <!-- select2 -->
    <script src="{{ asset('vendor/select2/js/select2.full.min.js') }}"></script>
    <!-- AdminLTE dashboard demo (This is only for demo purposes) -->
    <script src="{{ asset('vendor/summernote/summernote.min.js') }}"></script>
    {{-- dropzone --}}
    <script src="{{ asset('vendor/dropzone/min/dropzone.min.js') }}"></script>
    <script type="text/javascript">
        Dropzone.autoDiscover = false;
        var dropzoneFields = [];
    </script>
@endpush
