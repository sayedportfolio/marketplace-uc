@if ($customFields)
    <div class="col-12 mb-3">
        <h6 class="form-section-title"><i class="fas fa-list mr-2"></i>{{ trans('lang.main_fields') }}</h6>
    </div>
@endif

{{-- ===== SECTION: Basic Info ===== --}}
<div class="col-12 mb-1">
    <h6 class="form-section-title"><i class="fas fa-concierge-bell mr-2"></i>{{ trans('lang.e_service') }} Info</h6>
</div>

{{-- Left Column --}}
<div class="col-md-6">

    {{-- Image --}}
    <div class="form-group">
        <label class="form-label">{{ trans('lang.e_service_image') }}</label>
        <div style="width:100%" class="dropzone image" id="image" data-field="image">
            <div class="dz-message" data-dz-message>
                <i class="fas fa-cloud-upload-alt fa-2x" style="color:#adb5bd"></i>
                <p style="margin:6px 0 4px;font-size:13px">Drop image here or click to upload</p>
                <span class="badge badge-light border" style="font-size:11px;font-weight:normal">
                    <i class="fas fa-info-circle text-primary mr-1"></i>JPEG, PNG, JPG, GIF, SVG &nbsp;|&nbsp; Max:
                    <strong>2 MB</strong>
                </span>
            </div>
        </div>
        <div id="dz-error-image" class="alert alert-danger mt-1 py-1 px-2" style="display:none;font-size:12px"></div>
        <div class="d-flex justify-content-between align-items-center mt-1">
            <small class="text-muted">{{ trans('lang.e_service_image_help') }} &nbsp;|&nbsp; <i
                    class="fas fa-info-circle"></i> Formats: JPEG, PNG, JPG, GIF, SVG &mdash; Max:
                <strong>2MB</strong></small>
            <a href="#loadMediaModal" data-dropzone="image" data-toggle="modal" data-target="#mediaModal"
                class="btn btn-outline-primary btn-sm">{{ trans('lang.media_select') }}</a>
        </div>
    </div>

    @prepend('scripts')
        <script type="text/javascript">
            var var16110647911349350349ble = [];
            @if (isset($eService) && $eService->hasMedia('image'))
                @foreach ($eService->getMedia('image') as $media)
                    var16110647911349350349ble.push({
                        name: "{!! $media->name !!}",
                        size: "{!! $media->size !!}",
                        type: "{!! $media->mime_type !!}",
                        uuid: "{!! $media->getCustomProperty('uuid') !!}",
                        thumb: "{!! $media->getUrl('thumb') !!}",
                        collection_name: "{!! $media->collection_name !!}"
                    });
                @endforeach
            @endif
            var dz_var16110647911349350349ble = $(".dropzone.image").dropzone({
                url: "{!! url('uploads/store') !!}",
                addRemoveLinks: true,
                maxFiles: 5 - var16110647911349350349ble.length,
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
                    @if (isset($eService) && $eService->hasMedia('image'))
                        var16110647911349350349ble.forEach(media => {
                            dzInit(this, media, media.thumb);
                        });
                    @endif
                },
                accept: function(file, done) {
                    dzAccept(file, done, this.element, "{!! config('medialibrary.icons_folder') !!}");
                },
                sending: function(file, xhr, formData) {
                    dzSendingMultiple(this, file, formData, '{!! csrf_token() !!}');
                },
                complete: function(file) {
                    dzCompleteMultiple(this, file);
                    dz_var16110647911349350349ble[0].mockFile = file;
                },
                removedfile: function(file) {
                    dzRemoveFileMultiple(
                        file, var16110647911349350349ble, '{!! url('eServices/remove-media') !!}',
                        'image', '{!! isset($eService) ? $eService->id : 0 !!}', '{!! url('uploads/clear') !!}',
                        '{!! csrf_token() !!}'
                    );
                }
            });
            dz_var16110647911349350349ble[0].mockFile = var16110647911349350349ble;
            dropzoneFields['image'] = dz_var16110647911349350349ble;
        </script>
    @endprepend

    {{-- Name --}}
    <div class="form-group">
        <label class="form-label">{{ trans('lang.e_service_name') }} <span class="text-danger">*</span></label>
        {!! Form::text('name', null, [
            'class' => 'form-control',
            'placeholder' => trans('lang.e_service_name_placeholder'),
        ]) !!}
        <small class="form-text text-muted">{{ trans('lang.e_service_name_help') }}</small>
    </div>

    {{-- Category --}}
    <div class="form-group">
        <label class="form-label">{{ trans('lang.e_service_category') }} <span class="text-danger">*</span></label>
        {!! Form::select('category_id', $category, isset($eService) ? $eService->category_id : null, [
            'class' => 'select2 form-control',
            'placeholder' => trans('lang.e_service_category_placeholder'),
        ]) !!}
        <small class="form-text text-muted">{{ trans('lang.e_service_category_help') }}</small>
    </div>

    {{-- E Provider --}}
    <div class="form-group">
        <label class="form-label">{{ trans('lang.e_service_e_provider_id') }} <span class="text-danger">*</span></label>
        {!! Form::select(
            'e_provider_id',
            $eProvider,
            isset($eService) ? $eService->e_provider_id : (isset($selectedProvider) ? $selectedProvider : ''),
            [
                'class' => 'select2 form-control',
                'placeholder' => trans('lang.e_service_e_provider_id_placeholder'),
            ],
        ) !!}
        <small class="form-text text-muted">{{ trans('lang.e_service_e_provider_id_help') }}</small>
    </div>

</div>

{{-- Right Column --}}
<div class="col-md-6">

    {{-- Price --}}
    <div class="form-group">
        <label class="form-label">{{ trans('lang.e_service_price') }} <span class="text-danger">*</span></label>
        <div class="input-group">
            {!! Form::number('price', null, [
                'class' => 'form-control',
                'step' => 'any',
                'min' => '0',
                'placeholder' => trans('lang.e_service_price_placeholder'),
            ]) !!}
            <div class="input-group-append">
                <span class="input-group-text text-bold px-3">{{ setting('default_currency', '$') }}</span>
            </div>
        </div>
        <small class="form-text text-muted">{{ trans('lang.e_service_price_help') }}</small>
    </div>

    {{-- Discount Price --}}
    <div class="form-group">
        <label class="form-label">{{ trans('lang.e_service_discount_price') }}</label>
        <div class="input-group">
            {!! Form::number('discount_price', null, [
                'class' => 'form-control',
                'step' => 'any',
                'min' => '0',
                'placeholder' => trans('lang.e_service_discount_price_placeholder'),
            ]) !!}
            <div class="input-group-append">
                <span class="input-group-text text-bold px-3">{{ setting('default_currency', '$') }}</span>
            </div>
        </div>
        <small class="form-text text-muted">{{ trans('lang.e_service_discount_price_help') }}</small>
    </div>

    {{-- Price Unit --}}
    <div class="form-group">
        <label class="form-label">{{ trans('lang.e_service_price_unit') }} <span class="text-danger">*</span></label>
        {!! Form::select(
            'price_unit',
            [
                'hourly' => trans('lang.e_service_price_unit_hourly'),
                'fixed' => trans('lang.e_service_price_unit_fixed'),
            ],
            null,
            ['class' => 'select2 form-control'],
        ) !!}
        <small class="form-text text-muted">{{ trans('lang.e_service_price_unit_help') }}</small>
    </div>

    {{-- Quantity Unit --}}
    <div class="form-group">
        <label class="form-label">{{ trans('lang.e_service_quantity_unit') }}</label>
        {!! Form::text('quantity_unit', null, [
            'class' => 'form-control',
            'placeholder' => trans('lang.e_service_quantity_unit_placeholder'),
        ]) !!}
        <small class="form-text text-muted">{{ trans('lang.e_service_quantity_unit_help') }}</small>
    </div>

    {{-- Duration --}}
    <div class="form-group">
        <label class="form-label">{{ trans('lang.e_service_duration') }} <span class="text-danger">*</span></label>
        <div class="input-group timepicker duration" data-target-input="nearest">
            {!! Form::text('duration', null, [
                'class' => 'form-control datetimepicker-input',
                'placeholder' => trans('lang.e_service_duration_placeholder'),
                'data-target' => '.timepicker.duration',
                'data-toggle' => 'datetimepicker',
                'autocomplete' => 'off',
            ]) !!}
            <div class="input-group-append" data-target=".timepicker.duration" data-toggle="datetimepicker">
                <div class="input-group-text"><i class="fas fa-business-time"></i></div>
            </div>
        </div>
        <small class="form-text text-muted">{{ trans('lang.e_service_duration_help') }}</small>
    </div>

</div>

{{-- Description — full row --}}
<div class="col-12">
    <div class="form-group">
        <label class="form-label">{{ trans('lang.e_service_description') }} <span class="text-danger">*</span></label>
        {!! Form::textarea('description', null, [
            'class' => 'form-control',
            'rows' => 3,
            'placeholder' => trans('lang.e_service_description_placeholder'),
        ]) !!}
        <small class="form-text text-muted">{{ trans('lang.e_service_description_help') }}</small>
    </div>
</div>

{{-- Custom Fields --}}
@if ($customFields)
    <div class="col-12 mt-2">
        <h6 class="form-section-title"><i class="fas fa-puzzle-piece mr-2"></i>{{ trans('lang.custom_field_plural') }}
        </h6>
        <div class="custom-field-container mt-2">{!! $customFields !!}</div>
    </div>
@endif

{{-- ===== Submit Row ===== --}}
<div class="col-12 border-top pt-4 mt-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap:12px">
        {{-- Left: toggles --}}
        <div class="d-flex flex-wrap align-items-center" style="gap:16px">
            <div class="d-flex align-items-center" style="gap:6px">
                {!! Form::hidden('featured', 0, ['id' => 'hidden_featured']) !!}
                <div class="icheck-{{ setting('theme_color') }}">
                    {!! Form::checkbox('featured', 1, null, ['id' => 'chk_featured']) !!}
                    <label for="chk_featured" class="mb-0"></label>
                </div>
                <span class="form-label mb-0">Featured</span>
            </div>
            <div class="d-flex align-items-center" style="gap:6px">
                {!! Form::hidden('enable_booking', 0, ['id' => 'hidden_enable_booking']) !!}
                <div class="icheck-{{ setting('theme_color') }}">
                    {!! Form::checkbox('enable_booking', 1, null, ['id' => 'chk_enable_booking']) !!}
                    <label for="chk_enable_booking" class="mb-0"></label>
                </div>
                <span class="form-label mb-0">Enable Booking <small class="text-muted">(Customer can place a
                        booking)</small></span>
            </div>
            <div class="d-flex align-items-center" style="gap:6px">
                {!! Form::hidden('available', 0, ['id' => 'hidden_available']) !!}
                <div class="icheck-{{ setting('theme_color') }}">
                    {!! Form::checkbox('available', 1, null, ['id' => 'chk_available']) !!}
                    <label for="chk_available" class="mb-0"></label>
                </div>
                <span class="form-label mb-0">Available</span>
            </div>
        </div>
        {{-- Right: action buttons --}}
        <div class="d-flex" style="gap:8px">
            <a href="{!! route('eServices.index') !!}" class="btn btn-default">
                <i class="fa fa-undo mr-1"></i>{{ trans('lang.cancel') }}
            </a>
            <button type="submit" class="btn btn-primary">
                <i class="fa fa-save mr-1"></i>{{ trans('lang.save') }} {{ trans('lang.e_service') }}
            </button>
        </div>
    </div>
</div>
