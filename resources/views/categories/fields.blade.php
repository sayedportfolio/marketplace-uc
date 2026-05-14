{{-- ===== SECTION: Basic Info ===== --}}
<div class="col-12 mb-2">
    <h6 class="form-section-title"><i class="fas fa-tags mr-2"></i>{{ trans('lang.category') }} Info</h6>
</div>

{{-- Left Column: Image --}}
<div class="col-md-4">
    <div class="form-group">
        <label class="form-label">{{ trans('lang.category_image') }}</label>
        <div style="width:100%" class="dropzone image" id="image" data-field="image">
            <input type="hidden" name="image">
            <div class="dz-message" data-dz-message>
                <i class="fas fa-cloud-upload-alt fa-2x" style="color:#adb5bd"></i>
                <p style="margin:10px 0 4px;font-size:13px">Drop image here or click to upload</p>
                <span class="badge badge-light border" style="font-size:11px;font-weight:normal">
                    <i class="fas fa-info-circle text-primary mr-1"></i>JPEG, PNG, JPG, GIF, SVG &nbsp;|&nbsp; Max:
                    <strong>2 MB</strong>
                </span>
            </div>
        </div>
        <div id="dz-error-image" class="alert alert-danger mt-1 py-1 px-2" style="display:none;font-size:12px"></div>
        <div class="d-flex justify-content-between align-items-center mt-1">
            <small class="text-muted">{{ trans('lang.category_image_help') }} &nbsp;|&nbsp; <i
                    class="fas fa-info-circle"></i> Formats: JPEG, PNG, JPG, GIF, SVG &mdash; Max:
                <strong>2MB</strong></small>
            <a href="#loadMediaModal" data-dropzone="image" data-toggle="modal" data-target="#mediaModal"
                class="btn btn-outline-primary btn-sm">{{ trans('lang.media_select') }}</a>
        </div>
    </div>

    @prepend('scripts')
        <script type="text/javascript">
            var var16110650672130312723ble = '';
            @if (isset($category) && $category->hasMedia('image'))
                var16110650672130312723ble = {
                    name: "{!! $category->getFirstMedia('image')->name !!}",
                    size: "{!! $category->getFirstMedia('image')->size !!}",
                    type: "{!! $category->getFirstMedia('image')->mime_type !!}",
                    collection_name: "{!! $category->getFirstMedia('image')->collection_name !!}"
                };
            @endif
            var dz_var16110650672130312723ble = $(".dropzone.image").dropzone({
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
                    @if (isset($category) && $category->hasMedia('image'))
                        dzInit(this, var16110650672130312723ble, '{!! url($category->getFirstMediaUrl('image', 'thumb')) !!}')
                    @endif
                },
                accept: function(file, done) {
                    dzAccept(file, done, this.element, "{!! config('medialibrary.icons_folder') !!}");
                },
                sending: function(file, xhr, formData) {
                    dzSending(this, file, formData, '{!! csrf_token() !!}');
                },
                maxfilesexceeded: function(file) {
                    dz_var16110650672130312723ble[0].mockFile = '';
                    dzMaxfile(this, file);
                },
                complete: function(file) {
                    dzComplete(this, file, var16110650672130312723ble, dz_var16110650672130312723ble[0].mockFile);
                    dz_var16110650672130312723ble[0].mockFile = file;
                },
                removedfile: function(file) {
                    dzRemoveFile(
                        file, var16110650672130312723ble, '{!! url('categories/remove-media') !!}',
                        'image', '{!! isset($category) ? $category->id : 0 !!}', '{!! url('uploads/clear') !!}',
                        '{!! csrf_token() !!}'
                    );
                }
            });
            dz_var16110650672130312723ble[0].mockFile = var16110650672130312723ble;
            dropzoneFields['image'] = dz_var16110650672130312723ble;
        </script>
    @endprepend
</div>

{{-- Middle Column: Name + Order --}}
<div class="col-md-8">
    <div class="row">
        <div class="col-md-6">
            <div class="form-group">
                <label class="form-label">{{ trans('lang.category_name') }} <span class="text-danger">*</span></label>
                {!! Form::text('name', null, [
                    'class' => 'form-control',
                    'placeholder' => trans('lang.category_name_placeholder'),
                ]) !!}
                <small class="form-text text-muted">{{ trans('lang.category_name_help') }}</small>
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                <label class="form-label">{{ trans('lang.category_order') }}</label>
                {!! Form::number('order', null, [
                    'class' => 'form-control',
                    'step' => '1',
                    'min' => '0',
                    'placeholder' => trans('lang.category_order_placeholder'),
                ]) !!}
                <small class="form-text text-muted">{{ trans('lang.category_order_help') }}</small>
            </div>
        </div>
        <div class="col-12">
            <div class="form-group">
                <label class="form-label">{{ trans('lang.category_description') }}</label>
                {!! Form::textarea('description', null, [
                    'class' => 'form-control',
                    'rows' => 4,
                    'placeholder' => trans('lang.category_description_placeholder'),
                ]) !!}
                <small class="form-text text-muted">{{ trans('lang.category_description_help') }}</small>
            </div>
        </div>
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
        <div class="d-flex flex-wrap align-items-center" style="gap:16px">
            <div class="d-flex align-items-center" style="gap:6px">
                {!! Form::hidden('featured', 0, ['id' => 'hidden_featured']) !!}
                <div class="icheck-{{ setting('theme_color') }}">
                    {!! Form::checkbox('featured', 1, null, ['id' => 'chk_featured']) !!}
                    <label for="chk_featured" class="mb-0"></label>
                </div>
                <label class="form-label mb-0">{{ trans('lang.category_featured') }}</label>
            </div>
        </div>
        <div class="d-flex" style="gap:8px">
            <a href="{!! route('categories.index') !!}" class="btn btn-default">
                <i class="fa fa-undo mr-1"></i>{{ trans('lang.cancel') }}
            </a>
            <button type="submit" class="btn btn-primary">
                <i class="fa fa-save mr-1"></i>{{ trans('lang.save') }} {{ trans('lang.category') }}
            </button>
        </div>
    </div>
</div>
