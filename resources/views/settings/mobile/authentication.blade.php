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
    {{-- Color Picker --}}
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-colorpicker/css/bootstrap-colorpicker.min.css') }}">
@endpush
@section('settings_title', trans('lang.app_setting_mobile'))
@section('settings_content')
    @include('flash::message')
    @include('adminlte-templates::common.errors')
    <div class="clearfix"></div>
    <div class="card">
        <div class="card-header">
            <div class="d-flex align-items-center" style="gap:8px">
                <i class="fas fa-lock" style="color:var(--primary)"></i>
                <span style="font-size:14px;font-weight:600">{{ trans('lang.app_setting_' . $tab) }}</span>
            </div>
        </div>
        <div class="card-body">
            {!! Form::open(['url' => ['settings/update'], 'method' => 'patch']) !!}
            <div class="row">
                <h5 class="col-12 pb-4"><i class="mr-3 fas fa-comment-alt"></i>{!! trans('lang.app_setting_authentication') !!}</h5>
                <!-- 'Boolean enable_facebook Field' -->
                <div class="form-group col-12 align-items-baseline d-flex flex-column flex-md-row">
                    {!! Form::label('enable_otp', trans('lang.app_setting_enable_otp'), [
                        'class' => 'col-2 control-label text-right',
                    ]) !!}
                    {!! Form::hidden('enable_otp', 0, ['id' => 'hidden_enable_otp']) !!}
                    <div class="col-10 icheck-{{ setting('theme_color') }}">
                        {!! Form::checkbox('enable_otp', 1, setting('enable_otp', false)) !!}
                        <label for="enable_otp">{!! trans('lang.app_setting_enable_otp_help') !!}</label>
                    </div>
                </div>

                <!-- Submit Field -->
                <div class="form-group mt-4 col-12 text-right">
                    <button type="submit" class="btn bg-{{ setting('theme_color') }} mx-md-3 my-lg-0 my-xl-0 my-md-0 my-2">
                        <i class="fas fa-save"></i> {{ trans('lang.save') }} {{ trans('lang.app_setting') }}
                    </button>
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
    <!-- select2 -->
    <script src="{{ asset('vendor/select2/js/select2.full.min.js') }}"></script>
    <script src="{{ asset('vendor/bootstrap-colorpicker/js/bootstrap-colorpicker.min.js') }}"></script>
    <script type="text/javascript">
        Dropzone.autoDiscover = false;
        var dropzoneFields = [];
    </script>
@endpush
