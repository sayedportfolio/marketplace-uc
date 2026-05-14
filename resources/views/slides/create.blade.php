@extends('layouts.settings.default')
@section('settings_title', trans('lang.slide_create'))
@push('css_lib')
    <link rel="stylesheet" href="{{ asset('vendor/icheck-bootstrap/icheck-bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/dropzone/min/dropzone.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-colorpicker/css/bootstrap-colorpicker.min.css') }}">
@endpush
@section('settings_content')
    @include('flash::message')
    @include('adminlte-templates::common.errors')
    <div class="card">
        <div class="card-header">
            <div class="d-flex align-items-center w-100">
                <i class="fas fa-images mr-2" style="color:var(--primary)"></i>
                <span style="font-size:14px;font-weight:600">{{ trans('lang.slide_create') }}</span>
                <div class="ml-auto d-flex align-items-center" style="gap:6px">
                    @can('slides.index')
                        <a href="{{ route('slides.index') }}" class="btn btn-default btn-sm">
                            <i class="fas fa-list"></i> {{ trans('lang.slide_table') }}
                        </a>
                    @endcan
                </div>
            </div>
        </div>
        <div class="card-body">
            {!! Form::open(['route' => 'slides.store']) !!}
            <div class="row">
                @include('slides.fields')
            </div>
            {!! Form::close() !!}
        </div>
    </div>
    @include('layouts.media_modal')
@endsection
@push('scripts_lib')
    <script src="{{ asset('vendor/select2/js/select2.full.min.js') }}"></script>
    <script src="{{ asset('vendor/dropzone/min/dropzone.min.js') }}"></script>
    <script src="{{ asset('vendor/bootstrap-colorpicker/js/bootstrap-colorpicker.min.js') }}"></script>
@endpush
@push('scripts')
    <script type="text/javascript">
        $(".colorpicker-component, input[name$='color']").colorpicker({ format: 'hex' });
        $('.colorpicker-component').on('colorpickerChange', function(event) {
            $(this).find('.fa-square').css('color', event.color.toString());
        });
        Dropzone.autoDiscover = false;
        var dropzoneFields = [];
        var var1611572061640172530ble = '';
        var dz_var1611572061640172530ble = $(".dropzone.image").dropzone({
            url: "{!! url('uploads/store') !!}",
            addRemoveLinks: true,
            maxFiles: 1,
            maxFilesize: 2,
            acceptedFiles: 'image/jpeg,image/png,image/jpg,image/gif,image/svg+xml',
            init: function() {
                var _dz = this;
                _dz.on('error', function(file, message) {
                    var msg = (typeof message === 'object' && message.message) ? message.message : message;
                    $('#dz-error-image').text(msg).show();
                    setTimeout(function() { $('#dz-error-image').fadeOut(); }, 5000);
                    _dz.removeFile(file);
                });
            },
            accept: function(file, done) {
                dzAccept(file, done, this.element, "{!! config('medialibrary.icons_folder') !!}");
            },
            sending: function(file, xhr, formData) {
                dzSending(this, file, formData, '{!! csrf_token() !!}');
            },
            maxfilesexceeded: function(file) {
                dz_var1611572061640172530ble[0].mockFile = '';
                dzMaxfile(this, file);
            },
            complete: function(file) {
                dzComplete(this, file, var1611572061640172530ble, dz_var1611572061640172530ble[0].mockFile);
                dz_var1611572061640172530ble[0].mockFile = file;
            },
            removedfile: function(file) {
                dzRemoveFile(file, var1611572061640172530ble, '{!! url("slides/remove-media") !!}',
                    'image', '0', '{!! url("uploads/clear") !!}', '{!! csrf_token() !!}');
            }
        });
        dz_var1611572061640172530ble[0].mockFile = var1611572061640172530ble;
        dropzoneFields['image'] = dz_var1611572061640172530ble;
    </script>
@endpush