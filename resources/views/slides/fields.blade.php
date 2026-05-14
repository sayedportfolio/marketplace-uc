@if ($customFields)
    <h5 class="col-12 pb-4">{!! trans('lang.main_fields') !!}</h5>
@endif

<div class="col-md-6">
    <div class="form-group">
        {!! Form::label('order', trans('lang.slide_order'), ['class' => 'control-label']) !!}
        {!! Form::number('order', null, [
            'class' => 'form-control',
            'placeholder' => trans('lang.slide_order_placeholder'),
        ]) !!}
        <small class="form-text text-muted">{{ trans('lang.slide_order_help') }}</small>
    </div>
    <div class="form-group">
        {!! Form::label('text', trans('lang.slide_text'), ['class' => 'control-label']) !!}
        {!! Form::text('text', null, ['class' => 'form-control', 'placeholder' => trans('lang.slide_text_placeholder')]) !!}
        <small class="form-text text-muted">{{ trans('lang.slide_text_help') }}</small>
    </div>
    <div class="form-group">
        {!! Form::label('button', trans('lang.slide_button'), ['class' => 'control-label']) !!}
        {!! Form::text('button', null, [
            'class' => 'form-control',
            'placeholder' => trans('lang.slide_button_placeholder'),
        ]) !!}
        <small class="form-text text-muted">{{ trans('lang.slide_button_help') }}</small>
    </div>
    <div class="form-group">
        {!! Form::label('text_position', trans('lang.slide_text_position') . ' <span class=\"text-danger\">*</span>', ['class' => 'control-label']) !!}
        {!! Form::select(
            'text_position',
            [
                'top_start' => trans('lang.slide_top_start'),
                'top_center' => trans('lang.slide_top_center'),
                'top_end' => trans('lang.slide_top_end'),
                'center_start' => trans('lang.slide_center_start'),
                'center' => trans('lang.slide_center'),
                'center_end' => trans('lang.slide_center_end'),
                'bottom_start' => trans('lang.slide_bottom_start'),
                'bottom_center' => trans('lang.slide_bottom_center'),
                'bottom_end' => trans('lang.slide_bottom_end'),
            ],
            null,
            ['class' => 'select2 form-control'],
        ) !!}
        <small class="form-text text-muted">{{ trans('lang.slide_text_position_help') }}</small>
    </div>
    <div class="form-group">
        {!! Form::label('text_color', trans('lang.slide_text_color'), ['class' => 'control-label']) !!}
        <div class="input-group colorpicker-component">
            {!! Form::text('text_color', null, [
                'class' => 'form-control',
                'placeholder' => trans('lang.slide_text_color_placeholder'),
                'autocomplete' => 'off',
            ]) !!}
            <div class="input-group-append">
                <span class="input-group-text"><i class="fas fa-square"
                        style="color:{{ isset($slide) ? $slide['text_color'] : '#000' }}"></i></span>
            </div>
        </div>
        <small class="form-text text-muted">{{ trans('lang.slide_text_color_help') }}</small>
    </div>
    <div class="form-group">
        {!! Form::label('button_color', trans('lang.slide_button_color'), ['class' => 'control-label']) !!}
        <div class="input-group colorpicker-component">
            {!! Form::text('button_color', null, [
                'class' => 'form-control',
                'placeholder' => trans('lang.slide_button_color_placeholder'),
                'autocomplete' => 'off',
            ]) !!}
            <div class="input-group-append">
                <span class="input-group-text"><i class="fas fa-square"
                        style="color:{{ isset($slide) ? $slide['button_color'] : '#000' }}"></i></span>
            </div>
        </div>
        <small class="form-text text-muted">{{ trans('lang.slide_button_color_help') }}</small>
    </div>
    <div class="form-group">
        {!! Form::label('background_color', trans('lang.slide_background_color'), ['class' => 'control-label']) !!}
        <div class="input-group colorpicker-component">
            {!! Form::text('background_color', null, [
                'class' => 'form-control',
                'placeholder' => trans('lang.slide_background_color_placeholder'),
                'autocomplete' => 'off',
            ]) !!}
            <div class="input-group-append">
                <span class="input-group-text"><i class="fas fa-square"
                        style="color:{{ isset($slide) ? $slide['background_color'] : '#000' }}"></i></span>
            </div>
        </div>
        <small class="form-text text-muted">{{ trans('lang.slide_background_color_help') }}</small>
    </div>
</div>

<div class="col-md-6">
    <div class="form-group">
        {!! Form::label('indicator_color', trans('lang.slide_indicator_color'), ['class' => 'control-label']) !!}
        <div class="input-group colorpicker-component">
            {!! Form::text('indicator_color', null, [
                'class' => 'form-control',
                'placeholder' => trans('lang.slide_indicator_color_placeholder'),
                'autocomplete' => 'off',
            ]) !!}
            <div class="input-group-append">
                <span class="input-group-text"><i class="fas fa-square"
                        style="color:{{ isset($slide) ? $slide['indicator_color'] : '#000' }}"></i></span>
            </div>
        </div>
        <small class="form-text text-muted">{{ trans('lang.slide_indicator_color_help') }}</small>
    </div>
    <div class="form-group">
        {!! Form::label('image', trans('lang.slide_image'), ['class' => 'control-label']) !!}
        <div style="width:100%" class="dropzone image" id="image" data-field="image">
            <input type="hidden" name="image">
            <div class="dz-message" data-dz-message>
                <i class="fas fa-cloud-upload-alt fa-2x" style="color:#adb5bd"></i>
                <p style="margin:6px 0 4px;font-size:13px">Drop image here or click to upload</p>
                <span class="badge badge-light border" style="font-size:11px;font-weight:normal">
                    JPEG, PNG, JPG, GIF, SVG &nbsp;|&nbsp; Max: <strong>2 MB</strong>
                </span>
            </div>
        </div>
        <div id="dz-error-image" class="alert alert-danger mt-1 py-1 px-2" style="display:none;font-size:12px"></div>
        <a href="#loadMediaModal" data-dropzone="image" data-toggle="modal" data-target="#mediaModal"
            class="btn btn-outline-{{ setting('theme_color', 'primary') }} btn-sm float-right mt-1">{{ trans('lang.media_select') }}</a>
        <small class="form-text text-muted">{{ trans('lang.slide_image_help') }}</small>
    </div>

    @prepend('scripts')
        <script type="text/javascript">
            var var1611572061640172530ble = '';
            @if (isset($slide) && $slide->hasMedia('image'))
                var1611572061640172530ble = {
                    name: "{!! $slide->getFirstMedia('image')->name !!}",
                    size: "{!! $slide->getFirstMedia('image')->size !!}",
                    type: "{!! $slide->getFirstMedia('image')->mime_type !!}",
                    collection_name: "{!! $slide->getFirstMedia('image')->collection_name !!}"
                };
            @endif
            var dz_var1611572061640172530ble = $(".dropzone.image").dropzone({
                url: "{!! url('uploads/store') !!}",
                addRemoveLinks: true,
                maxFiles: 1,
                maxFilesize: 2,
                acceptedFiles: 'image/jpeg,image/png,image/jpg,image/gif,image/svg+xml',
                init: function() {
                    var _dz = this;
                    _dz.on('error', function(file, message) {
                        var msg = (typeof message === 'object' && message.message) ? message.message :
                            message;
                        $('#dz-error-image').text(msg).show();
                        setTimeout(function() {
                            $('#dz-error-image').fadeOut();
                        }, 5000);
                        _dz.removeFile(file);
                    });
                    @if (isset($slide) && $slide->hasMedia('image'))
                        dzInit(this, var1611572061640172530ble, '{!! url($slide->getFirstMediaUrl('image', 'thumb')) !!}')
                    @endif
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
                    dzRemoveFile(
                        file, var1611572061640172530ble, '{!! url('slides/remove-media') !!}',
                        'image', '{!! isset($slide) ? $slide->id : 0 !!}', '{!! url('uplaods/clear') !!}',
                        '{!! csrf_token() !!}'
                    );
                }
            });
            dz_var1611572061640172530ble[0].mockFile = var1611572061640172530ble;
            dropzoneFields['image'] = dz_var1611572061640172530ble;
        </script>
    @endprepend

    <div class="form-group">
        {!! Form::label('image_fit', trans('lang.slide_image_fit') . ' <span class=\"text-danger\">*</span>', ['class' => 'control-label']) !!}
        {!! Form::select(
            'image_fit',
            [
                'cover' => trans('lang.slide_cover'),
                'fill' => trans('lang.slide_fill'),
                'contain' => trans('lang.slide_contain'),
                'fit_height' => trans('lang.slide_fit_height'),
                'fit_width' => trans('lang.slide_fit_width'),
                'none' => trans('lang.slide_none'),
                'scale_down' => trans('lang.slide_scale_down'),
            ],
            null,
            ['class' => 'select2 form-control'],
        ) !!}
        <small class="form-text text-muted">{{ trans('lang.slide_image_fit_help') }}</small>
    </div>
    <div class="form-group">
        {!! Form::label('e_service_id', trans('lang.slide_e_service_id'), ['class' => 'control-label']) !!}
        {!! Form::select('e_service_id', $eService, null, [
            'data-empty' => trans('lang.slide_e_service_id_placeholder'),
            'class' => 'select2 not-required form-control',
        ]) !!}
        <small class="form-text text-muted">{{ trans('lang.slide_e_service_id_help') }}</small>
    </div>
    <div class="form-group">
        {!! Form::label('e_provider_id', trans('lang.slide_e_provider_id'), ['class' => 'control-label']) !!}
        {!! Form::select('e_provider_id', $eProvider, null, [
            'data-empty' => trans('lang.slide_e_provider_id_placeholder'),
            'class' => 'select2 not-required form-control',
        ]) !!}
        <small class="form-text text-muted">{{ trans('lang.slide_e_provider_id_help') }}</small>
    </div>
</div>

@if ($customFields)
    <div class="clearfix"></div>
    <div class="col-12 custom-field-container">
        <h5 class="col-12 pb-4">{!! trans('lang.custom_field_plural') !!}</h5>
        {!! $customFields !!}
    </div>
@endif

<div class="col-12 d-flex align-items-center justify-content-between border-top pt-4 mt-2">
    <div class="d-flex align-items-center" style="gap:8px">
        {!! Form::hidden('enabled', 0, ['id' => 'hidden_enabled']) !!}
        {!! Form::label('enabled', trans('lang.slide_enabled'), ['class' => 'control-label mb-0']) !!}
        <span class="icheck-{{ setting('theme_color') }}">
            {!! Form::checkbox('enabled', 1, null) !!}
            <label for="enabled"></label>
        </span>
    </div>
    <div class="d-flex align-items-center" style="gap:8px">
        <a href="{!! route('slides.index') !!}" class="btn btn-default btn-sm">
            <i class="fas fa-undo"></i> {{ trans('lang.cancel') }}
        </a>
        <button type="submit" class="btn bg-{{ setting('theme_color') }} btn-sm">
            <i class="fas fa-save"></i> {{ trans('lang.save') }} {{ trans('lang.slide') }}
        </button>
    </div>
</div>
