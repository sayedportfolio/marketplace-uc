@if ($customFields)
    <h5 class="col-12 pb-4">{!! trans('lang.main_fields') !!}</h5>
@endif
<div class="d-flex flex-column col-sm-12 col-md-6">
    <!-- Name Field -->
    <div class="form-group align-items-baseline d-flex flex-column flex-md-row">
        {!! Form::label('name', trans('lang.option_name') . ' <span class=\"text-danger\">*</span>', ['class' => 'col-md-3 control-label text-md-right mx-1']) !!}
        <div class="col-md-9">
            {!! Form::text('name', null, [
                'class' => 'form-control',
                'placeholder' => trans('lang.option_name_placeholder'),
            ]) !!}
            <div class="form-text text-muted">
                {{ trans('lang.option_name_help') }}
            </div>
        </div>
    </div>

    <!-- Image Field -->
    <div class="form-group align-items-start d-flex flex-column flex-md-row">
        {!! Form::label('image', trans('lang.option_image'), ['class' => 'col-md-3 control-label text-md-right mx-1']) !!}
        <div class="col-md-9">
            <div style="width: 100%" class="dropzone image" id="image" data-field="image">
                <input type="hidden" name="image">
                <div class="dz-message" data-dz-message>
                    <i class="fas fa-cloud-upload-alt fa-2x" style="color:#adb5bd"></i>
                    <p style="margin:6px 0 4px;font-size:13px">Drop image here or click to upload</p>
                    <span class="badge badge-light border" style="font-size:11px;font-weight:normal">
                        <i class="fas fa-info-circle text-primary mr-1"></i>JPEG, PNG, JPG, GIF, SVG &nbsp;|&nbsp; Max:
                        <strong>2 MB</strong>
                    </span>
                </div>
            </div>
            <div id="dz-error-image" class="alert alert-danger mt-1 py-1 px-2" style="display:none;font-size:12px">
            </div>
            <a href="#loadMediaModal" data-dropzone="image" data-toggle="modal" data-target="#mediaModal"
                class="btn btn-outline-{{ setting('theme_color', 'primary') }} btn-sm float-right mt-1">{{ trans('lang.media_select') }}</a>
            <div class="form-text text-muted w-50">
                {{ trans('lang.option_image_help') }} &nbsp;|&nbsp; <i class="fas fa-info-circle"></i> Formats: JPEG,
                PNG, JPG, GIF, SVG &mdash; Max: <strong>2MB</strong>
            </div>
        </div>
    </div>
    @prepend('scripts')
        <script type="text/javascript">
            var var1611346087953519449ble = '';
            @if (isset($option) && $option->hasMedia('image'))
                var1611346087953519449ble = {
                    name: "{!! $option->getFirstMedia('image')->name !!}",
                    size: "{!! $option->getFirstMedia('image')->size !!}",
                    type: "{!! $option->getFirstMedia('image')->mime_type !!}",
                    collection_name: "{!! $option->getFirstMedia('image')->collection_name !!}"
                };
            @endif
            var dz_var1611346087953519449ble = $(".dropzone.image").dropzone({
                url: "{!! url('uploads/store') !!}",
                addRemoveLinks: true,
                maxFiles: 1,
                maxFilesize: 2,
                acceptedFiles: 'image/jpeg,image/png,image/jpg,image/gif,image/svg+xml',
                dictInvalidFileType: 'Unsupported format. Allowed: JPEG, PNG, JPG, GIF, SVG.',
                dictFileTooBig: 'File too large. Max allowed: 2MB.',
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
                    @if (isset($option) && $option->hasMedia('image'))
                        dzInit(this, var1611346087953519449ble, '{!! url($option->getFirstMediaUrl('image', 'thumb')) !!}')
                    @endif
                },
                accept: function(file, done) {
                    dzAccept(file, done, this.element, "{!! config('medialibrary.icons_folder') !!}");
                },
                sending: function(file, xhr, formData) {
                    dzSending(this, file, formData, '{!! csrf_token() !!}');
                },
                maxfilesexceeded: function(file) {
                    dz_var1611346087953519449ble[0].mockFile = '';
                    dzMaxfile(this, file);
                },
                complete: function(file) {
                    dzComplete(this, file, var1611346087953519449ble, dz_var1611346087953519449ble[0].mockFile);
                    dz_var1611346087953519449ble[0].mockFile = file;
                },
                removedfile: function(file) {
                    dzRemoveFile(
                        file, var1611346087953519449ble, '{!! url('options/remove-media') !!}',
                        'image', '{!! isset($option) ? $option->id : 0 !!}', '{!! url('uplaods/clear') !!}',
                        '{!! csrf_token() !!}'
                    );
                }
            });
            dz_var1611346087953519449ble[0].mockFile = var1611346087953519449ble;
            dropzoneFields['image'] = dz_var1611346087953519449ble;
        </script>
    @endprepend


    <!-- Description Field -->
    <div class="form-group align-items-baseline d-flex flex-column flex-md-row">
        {!! Form::label('description', trans('lang.option_description') . ' <span class=\"text-danger\">*</span>', [
            'class' => 'col-md-3 control-label text-md-right mx-1',
        ]) !!}
        <div class="col-md-9">
            {!! Form::textarea('description', null, [
                'class' => 'form-control',
                'placeholder' => trans('lang.option_description_placeholder'),
            ]) !!}
            <div class="form-text text-muted">{{ trans('lang.option_description_help') }}</div>
        </div>
    </div>

</div>
<div class="d-flex flex-column col-sm-12 col-md-6">

    <!-- Price Field -->
    <div class="form-group align-items-baseline d-flex flex-column flex-md-row">
        {!! Form::label('price', trans('lang.option_price') . ' <span class=\"text-danger\">*</span>', ['class' => 'col-md-3 control-label text-md-right mx-1']) !!}
        <div class="col-md-9">
            {!! Form::number('price', null, [
                'class' => 'form-control',
                'step' => 'any',
                'min' => '0',
                'placeholder' => trans('lang.option_price_placeholder'),
            ]) !!}
            <div class="form-text text-muted">
                {{ trans('lang.option_price_help') }}
            </div>
        </div>
    </div>

    <!-- E Service Id Field -->
    <div class="form-group align-items-baseline d-flex flex-column flex-md-row">
        {!! Form::label('e_service_id', trans('lang.option_e_service_id') . ' <span class=\"text-danger\">*</span>', [
            'class' => 'col-md-3 control-label text-md-right mx-1',
        ]) !!}
        <div class="col-md-9">
            {!! Form::select('e_service_id', $eService, null, ['class' => 'select2 form-control']) !!}
            <div class="form-text text-muted">{{ trans('lang.option_e_service_id_help') }}</div>
        </div>
    </div>

    <!-- Option Group Id Field -->
    <div class="form-group align-items-baseline d-flex flex-column flex-md-row">
        {!! Form::label('option_group_id', trans('lang.option_option_group_id') . ' <span class=\"text-danger\">*</span>', [
            'class' => 'col-md-3 control-label text-md-right mx-1',
        ]) !!}
        <div class="col-md-9">
            {!! Form::select('option_group_id', $optionGroup, null, ['class' => 'select2 form-control']) !!}
            <div class="form-text text-muted">{{ trans('lang.option_option_group_id_help') }}</div>
        </div>
    </div>

</div>
@if ($customFields)
    <div class="clearfix"></div>
    <div class="col-12 custom-field-container">
        <h5 class="col-12 pb-4">{!! trans('lang.custom_field_plural') !!}</h5>
        {!! $customFields !!}
    </div>
@endif
<!-- Submit Field -->
<div
    class="form-group col-12 d-flex flex-column flex-md-row justify-content-md-end justify-content-sm-center border-top pt-4">
    <button type="submit" class="btn bg-{{ setting('theme_color') }} mx-md-3 my-lg-0 my-xl-0 my-md-0 my-2">
        <i class="fas fa-save"></i> {{ trans('lang.save') }} {{ trans('lang.option') }}</button>
    <a href="{!! route('options.index') !!}" class="btn btn-default"><i class="fas fa-undo"></i>
        {{ trans('lang.cancel') }}</a>
</div>
