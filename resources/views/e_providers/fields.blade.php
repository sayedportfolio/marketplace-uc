@if ($customFields)
    <div class="col-12 mb-3">
        <h6 class="form-section-title"><i class="fas fa-list mr-2"></i>{{ trans('lang.main_fields') }}</h6>
    </div>
@endif

{{-- ===== SECTION: Basic Info ===== --}}
<div class="col-12 mb-1">
    <h6 class="form-section-title"><i class="fas fa-store mr-2"></i>{{ trans('lang.e_provider') }} Info</h6>
</div>

{{-- Left Column --}}
<div class="col-md-6">

    {{-- Image --}}
    <div class="form-group">
        <label class="form-label">{{ trans('lang.e_provider_image') }}</label>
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
            <small class="text-muted">{{ trans('lang.e_provider_image_help') }} &nbsp;|&nbsp; <i
                    class="fas fa-info-circle"></i> Formats: JPEG, PNG, JPG, GIF, SVG &mdash; Max:
                <strong>2MB</strong></small>
            <a href="#loadMediaModal" data-dropzone="image" data-toggle="modal" data-target="#mediaModal"
                class="btn btn-outline-primary btn-sm">{{ trans('lang.media_select') }}</a>
        </div>
    </div>

    @prepend('scripts')
        <script type="text/javascript">
            var var16105363151854745906ble = [];
            @if (isset($eProvider) && $eProvider->hasMedia('image'))
                @foreach ($eProvider->getMedia('image') as $media)
                    var16105363151854745906ble.push({
                        name: "{!! $media->name !!}",
                        size: "{!! $media->size !!}",
                        type: "{!! $media->mime_type !!}",
                        uuid: "{!! $media->getCustomProperty('uuid') !!}",
                        thumb: "{!! $media->getUrl('thumb') !!}",
                        collection_name: "{!! $media->collection_name !!}"
                    });
                @endforeach
            @endif
            var dz_var16105363151854745906ble = $(".dropzone.image").dropzone({
                url: "{!! url('uploads/store') !!}",
                addRemoveLinks: true,
                maxFiles: 5 - var16105363151854745906ble.length,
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
                    @if (isset($eProvider) && $eProvider->hasMedia('image'))
                        var16105363151854745906ble.forEach(media => {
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
                    dz_var16105363151854745906ble[0].mockFile = file;
                },
                removedfile: function(file) {
                    dzRemoveFileMultiple(
                        file, var16105363151854745906ble, '{!! url('eProviders/remove-media') !!}',
                        'image', '{!! isset($eProvider) ? $eProvider->id : 0 !!}', '{!! url('uploads/clear') !!}',
                        '{!! csrf_token() !!}'
                    );
                }
            });
            dz_var16105363151854745906ble[0].mockFile = var16105363151854745906ble;
            dropzoneFields['image'] = dz_var16105363151854745906ble;
        </script>
    @endprepend

    {{-- Name --}}
    <div class="form-group">
        <label class="form-label">{{ trans('lang.e_provider_name') }} <span class="text-danger">*</span></label>
        {!! Form::text('name', null, [
            'class' => 'form-control',
            'placeholder' => trans('lang.e_provider_name_placeholder'),
        ]) !!}
        <small class="form-text text-muted">{{ trans('lang.e_provider_name_help') }}</small>
    </div>

    {{-- Provider Type --}}
    <div class="form-group">
        <label class="form-label">{{ trans('lang.e_provider_e_provider_type_id') }}</label>
        {!! Form::select('e_provider_type_id', $eProviderType, null, ['class' => 'select2 form-control']) !!}
        <small class="form-text text-muted">{{ trans('lang.e_provider_e_provider_type_id_help') }}</small>
    </div>


</div>

{{-- Right Column --}}
<div class="col-md-6">

    {{-- Phone --}}
    <div class="form-group">
        <label class="form-label">{{ trans('lang.e_provider_phone_number') }}</label>
        {!! Form::text('phone_number', null, [
            'class' => 'form-control',
            'placeholder' => trans('lang.e_provider_phone_number_placeholder'),
            'pattern' => '[0-9]{10}',
            'title' => '10-digit numeric phone number',
        ]) !!}
        <small class="form-text text-muted">{{ trans('lang.e_provider_phone_number_help') }} &nbsp;|&nbsp; <i
                class="fas fa-info-circle"></i> Numeric only, 10 digits</small>
    </div>

    {{-- Mobile --}}
    <div class="form-group">
        <label class="form-label">{{ trans('lang.e_provider_mobile_number') }}</label>
        {!! Form::text('mobile_number', null, [
            'class' => 'form-control',
            'placeholder' => trans('lang.e_provider_mobile_number_placeholder'),
            'pattern' => '[0-9]{10}',
            'title' => '10-digit numeric mobile number',
        ]) !!}
        <small class="form-text text-muted">{{ trans('lang.e_provider_mobile_number_help') }} &nbsp;|&nbsp; <i
                class="fas fa-info-circle"></i> Numeric only, 10 digits</small>
    </div>

    {{-- Availability Range --}}
    <div class="form-group">
        <label class="form-label">{{ trans('lang.e_provider_availability_range') }} <span
                class="text-danger">*</span></label>
        <div class="input-group">
            {!! Form::number('availability_range', null, [
                'class' => 'form-control',
                'step' => 'any',
                'min' => '0',
                'placeholder' => trans('lang.e_provider_availability_range_placeholder'),
            ]) !!}
            <div class="input-group-append">
                <span class="input-group-text">{{ trans('lang.app_setting_' . setting('distance_unit', 'mi')) }}</span>
            </div>
        </div>
        <small class="form-text text-muted">{{ trans('lang.e_provider_availability_range_help') }}</small>
    </div>

    {{-- Taxes (single) --}}
    <div class="form-group">
        <label class="form-label">{{ trans('lang.e_provider_taxes') }}</label>
        {!! Form::select('taxes[]', $tax, $taxesSelected[0] ?? null, ['class' => 'select2 form-control']) !!}
        <small class="form-text text-muted">{{ trans('lang.e_provider_taxes_help') }}</small>
    </div>

</div>

{{-- Description — full row --}}
<div class="col-12">
    <div class="form-group">
        <label class="form-label">{{ trans('lang.e_provider_description') }}</label>
        {!! Form::textarea('description', null, [
            'class' => 'form-control',
            'rows' => 3,
            'placeholder' => trans('lang.e_provider_description_placeholder'),
        ]) !!}
        <small class="form-text text-muted">{{ trans('lang.e_provider_description_help') }}</small>
    </div>
</div>

{{-- ===== SECTION: People & Places ===== --}}
<div class="col-12 mt-2 mb-1">
    <h6 class="form-section-title"><i class="fas fa-users mr-2"></i>People &amp; Places</h6>
</div>

<div class="col-md-6">
    {{-- Employee (single user) --}}
    <div class="form-group">
        <label class="form-label">{{ trans('lang.employee') }}</label>
        {!! Form::select('users[]', $user, $usersSelected[0] ?? null, [
            'class' => 'select2 form-control',
        ]) !!}
        <small class="form-text text-muted">{{ trans('lang.e_provider_users_help') }}</small>
    </div>
</div>

<div class="col-md-6">
    {{-- Address (single) --}}
    <div class="form-group">
        <label class="form-label">{{ trans('lang.e_provider_addresses') }}</label>
        {!! Form::select('addresses[]', $address, $addressesSelected[0] ?? null, [
            'class' => 'select2 form-control',
        ]) !!}
        <div class="d-flex justify-content-between">
            <small class="form-text text-muted">{{ trans('lang.e_provider_addresses_help') }}</small>
            @can('addresses.create')
                <a href="{{ route('addresses.create') }}" class="text-primary" style="font-size:12px">
                    <i class="fas fa-plus mr-1"></i>{{ __('lang.address_create') }}
                </a>
            @endcan
        </div>
    </div>
</div>

{{-- ===== SECTION: Service Cities ===== --}}
<div class="col-12 mt-2 mb-1">
    <h6 class="form-section-title"><i class="fas fa-map-marked-alt mr-2"></i>Service Cities</h6>
</div>

<div class="col-md-4">
    <div class="form-group">
        <label class="form-label">State</label>
        <select name="state_id" id="provider_state_id" class="form-control">
            <option value="">— Select State —</option>
            @foreach (\App\Models\State::active()->orderBy('name')->get() as $state)
                <option value="{{ $state->id }}">{{ $state->name }}</option>
            @endforeach
        </select>
    </div>
</div>

<div class="col-md-4">
    <div class="form-group">
        <label class="form-label">District</label>
        <select name="district_id" id="provider_district_id" class="form-control" disabled>
            <option value="">— Select District —</option>
        </select>
    </div>
</div>

<div class="col-md-4">
    <div class="form-group">
        <label class="form-label">Cities</label>
        {!! Form::select(
            'cities[]',
            isset($eProvider) ? $eProvider->cities->pluck('name', 'id') : [],
            isset($eProvider) ? $eProvider->cities->pluck('id')->toArray() : [],
            ['class' => 'select2 form-control', 'multiple' => 'multiple', 'id' => 'provider_cities'],
        ) !!}
        <small class="form-text text-muted"><i class="fas fa-info-circle mr-1"></i>State → District → Cities</small>
    </div>
</div>

{{-- Custom Fields --}}
@if ($customFields)
    <div class="col-12 mt-2">
        <h6 class="form-section-title"><i
                class="fas fa-puzzle-piece mr-2"></i>{{ trans('lang.custom_field_plural') }}
        </h6>
        <div class="custom-field-container mt-2">{!! $customFields !!}</div>
    </div>
@endif

{{-- ===== Submit Row ===== --}}
<div class="col-12 border-top pt-4 mt-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap:12px">
        {{-- Left: toggles --}}
        <div class="d-flex flex-wrap align-items-center" style="gap:16px">
            @role('admin')
                <div class="d-flex align-items-center" style="gap:8px">
                    <label class="form-label mb-0">{{ trans('lang.e_provider_accepted') }}</label>
                    {!! Form::select(
                        'verification_status',
                        ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'],
                        null,
                        ['class' => 'form-control form-control-sm', 'style' => 'width:130px'],
                    ) !!}
                </div>
            @endrole
            <div class="d-flex align-items-center" style="gap:6px">
                {!! Form::hidden('available', 0, ['id' => 'hidden_available']) !!}
                <div class="icheck-{{ setting('theme_color') }}">
                    {!! Form::checkbox('available', 1, isset($eProvider) ? (bool) $eProvider->available : null, [
                        'id' => 'chk_available',
                    ]) !!}
                    <label for="chk_available" class="mb-0"></label>
                </div>
                <label class="form-label mb-0">{{ trans('lang.e_provider_available') }}</label>
            </div>
            <div class="d-flex align-items-center" style="gap:6px">
                {!! Form::hidden('featured', 0, ['id' => 'hidden_featured']) !!}
                <div class="icheck-{{ setting('theme_color') }}">
                    {!! Form::checkbox('featured', 1, isset($eProvider) ? (bool) $eProvider->featured : null, [
                        'id' => 'chk_featured',
                    ]) !!}
                    <label for="chk_featured" class="mb-0"></label>
                </div>
                <label class="form-label mb-0">{{ trans('lang.e_provider_featured') }}</label>
            </div>
        </div>
        {{-- Right: action buttons --}}
        <div class="d-flex" style="gap:8px">
            <a href="{!! route('eProviders.index') !!}" class="btn btn-default">
                <i class="fa fa-undo mr-1"></i>{{ trans('lang.cancel') }}
            </a>
            <button type="submit" class="btn btn-primary">
                <i class="fa fa-save mr-1"></i>{{ trans('lang.save') }} {{ trans('lang.e_provider') }}
            </button>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        $(document).ready(function() {
            $('#provider_cities').select2({
                placeholder: 'Select cities',
                allowClear: true
            });

            @if (isset($eProvider) && $eProvider->cities->count() > 0)
                var firstCity = {!! json_encode($eProvider->cities->first()->load('district.state')) !!};
                var isInitialLoad = true;
                var savedDistrictId = null,
                    savedStateId = null;
                if (firstCity && firstCity.district) {
                    savedStateId = firstCity.district.state_id;
                    savedDistrictId = firstCity.district_id;
                }
            @endif

            $('#provider_state_id').on('change', function() {
                const stateId = $(this).val();
                const districtSelect = $('#provider_district_id');
                districtSelect.prop('disabled', true).html('<option value="">Loading...</option>');
                @if (isset($eProvider) && $eProvider->cities->count() > 0)
                    if (typeof isInitialLoad === 'undefined' || !isInitialLoad) $('#provider_cities').val(
                        null).trigger('change');
                @else
                    $('#provider_cities').val(null).trigger('change');
                @endif
                if (stateId) {
                    $.get('/api/geography/states/' + stateId + '/districts', function(response) {
                        districtSelect.html('<option value="">Select District</option>');
                        response.data.forEach(d => districtSelect.append('<option value="' + d.id +
                            '">' + d.name + '</option>'));
                        districtSelect.prop('disabled', false);
                        @if (isset($eProvider) && $eProvider->cities->count() > 0)
                            if (typeof savedDistrictId !== 'undefined' && savedDistrictId &&
                                isInitialLoad) {
                                $('#provider_district_id').val(savedDistrictId).trigger('change');
                                isInitialLoad = false;
                            }
                        @endif
                    });
                } else {
                    districtSelect.html('<option value="">Select District</option>').prop('disabled', true);
                }
            });

            $('#provider_district_id').on('change', function() {
                const districtId = $(this).val();
                const citiesSelect = $('#provider_cities');
                @if (isset($eProvider) && $eProvider->cities->count() > 0)
                    if (typeof isInitialLoad === 'undefined' || !isInitialLoad) citiesSelect.empty()
                        .trigger('change');
                @else
                    citiesSelect.empty().trigger('change');
                @endif
                if (districtId) {
                    $.get('/api/geography/districts/' + districtId + '/cities', function(response) {
                        response.data.forEach(function(city) {
                            if (!citiesSelect.find("option[value='" + city.id + "']")
                                .length)
                                citiesSelect.append(new Option(city.name, city.id, false,
                                    false));
                        });
                        citiesSelect.trigger('change');
                    });
                }
            });

            @if (isset($eProvider) && $eProvider->cities->count() > 0)
                if (typeof savedStateId !== 'undefined' && savedStateId)
                    $('#provider_state_id').val(savedStateId).trigger('change');
            @endif
        });
    </script>
@endpush

