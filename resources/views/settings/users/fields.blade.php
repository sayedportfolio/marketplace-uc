@if ($customFields)
    <div class="col-12 mb-3">
        <p class="text-uppercase text-muted mb-0"
            style="font-size:11px;letter-spacing:.5px;border-bottom:1px solid #eee;padding-bottom:8px">
            {!! trans('lang.main_fields') !!}
        </p>
    </div>
@endif

{{-- Row 1: Name + Avatar --}}
<div class="col-12 col-md-6">
    <div class="form-group row">
        <label for="name" class="col-3 col-form-label text-right">{{ trans('lang.user_name') }} <span
                class="text-danger">*</span></label>
        <div class="col-9">
            {!! Form::text('name', null, ['class' => 'form-control', 'placeholder' => trans('lang.user_name_placeholder')]) !!}
            <small class="form-text text-muted">{{ trans('lang.user_name_help') }}</small>
        </div>
    </div>
    <div class="form-group row">
        <label for="email" class="col-3 col-form-label text-right">{{ trans('lang.user_email') }} <span
                class="text-danger">*</span></label>
        <div class="col-9">
            {!! Form::text('email', null, [
                'class' => 'form-control',
                'placeholder' => trans('lang.user_email_placeholder'),
            ]) !!}
            <small class="form-text text-muted">{{ trans('lang.user_email_help') }}</small>
        </div>
    </div>
    <div class="form-group row">
        {!! Form::label('phone_number', trans('lang.user_phone_number'), ['class' => 'col-3 col-form-label text-right']) !!}
        <div class="col-9">
            {!! Form::text('phone_number', null, [
                'class' => 'form-control',
                'placeholder' => trans('lang.user_phone_number_placeholder'),
            ]) !!}
            <small class="form-text text-muted">{{ trans('lang.user_phone_number_help') }}</small>
        </div>
    </div>
    <div class="form-group row">
        <label for="password" class="col-3 col-form-label text-right">{{ trans('lang.user_password') }} <span
                class="text-danger">*</span></label>
        <div class="col-9">
            {!! Form::password('password', [
                'class' => 'form-control',
                'placeholder' => trans('lang.user_password_placeholder'),
            ]) !!}
            <small class="form-text text-muted">{{ trans('lang.user_password_help') }}</small>
        </div>
    </div>
    @can('permissions.index')
        <div class="form-group row">
            {!! Form::label('roles[]', trans('lang.user_role_id'), ['class' => 'col-3 col-form-label text-right']) !!}
            <div class="col-9">
                {!! Form::select('roles[]', $role, $rolesSelected, [
                    'class' => 'select2 form-control',
                    'multiple' => 'multiple',
                ]) !!}
                <small class="form-text text-muted">{{ trans('lang.user_role_id_help') }}</small>
            </div>
        </div>
    @endcan
</div>

{{-- Right: Avatar --}}
<div class="col-12 col-md-6">
    <div class="form-group row">
        {!! Form::label('avatar', trans('lang.user_avatar'), ['class' => 'col-3 col-form-label text-right']) !!}
        <div class="col-9">
            <div class="dropzone avatar" id="avatar" data-field="avatar"
                style="min-height:110px;border:2px dashed #dee2e6;border-radius:6px;background:#fafafa">
                <input type="hidden" name="avatar">
                <div class="dz-message text-center py-3" data-dz-message>
                    <i class="fas fa-cloud-upload-alt fa-2x text-muted mb-1"></i>
                    <p class="mb-1" style="font-size:12px">{{ __('Drop image here or click to upload') }}</p>
                    <span class="badge badge-light border" style="font-size:11px;font-weight:normal">
                        JPEG, PNG, JPG, GIF, SVG &nbsp;|&nbsp; Max <strong>2MB</strong>
                    </span>
                </div>
            </div>
            <div id="dz-error-avatar" class="alert alert-danger mt-1 py-1 px-2" style="display:none;font-size:12px">
            </div>
            <div class="d-flex justify-content-between align-items-center mt-1">
                <small class="form-text text-muted mb-0">{{ trans('lang.user_avatar_help') }}</small>
                <a href="#loadMediaModal" data-dropzone="avatar" data-toggle="modal" data-target="#mediaModal"
                    class="btn btn-outline-{{ setting('theme_color', 'primary') }} btn-sm">
                    {{ trans('lang.media_select') }}
                </a>
            </div>
        </div>
    </div>
</div>

@prepend('scripts')
    <script>
        var user_avatar = '';
        @if (isset($user) && $user->hasMedia('avatar'))
            user_avatar = {
                name: "{!! $user->getFirstMedia('avatar')->name !!}",
                size: "{!! $user->getFirstMedia('avatar')->size !!}",
                type: "{!! $user->getFirstMedia('avatar')->mime_type !!}",
                collection_name: "{!! $user->getFirstMedia('avatar')->collection_name !!}"
            };
        @endif
        var dz_user_avatar = $(".dropzone.avatar").dropzone({
            url: "{!! url('uploads/store') !!}",
            addRemoveLinks: true,
            maxFiles: 1,
            maxFilesize: 2,
            acceptedFiles: 'image/jpeg,image/png,image/jpg,image/gif,image/svg+xml',
            dictInvalidFileType: 'Unsupported format. Allowed: JPEG, PNG, JPG, GIF, SVG.',
            dictFileTooBig: 'File too large. Max: 2MB.',
            init: function() {
                var _dz = this;
                _dz.on('error', function(file, message) {
                    var msg = (typeof message === 'object' && message.message) ? message.message :
                        message;
                    $('#dz-error-avatar').text(msg).show();
                    setTimeout(function() {
                        $('#dz-error-avatar').fadeOut();
                    }, 5000);
                    _dz.removeFile(file);
                });
                @if (isset($user) && $user->hasMedia('avatar'))
                    dzInit(this, user_avatar, '{!! url($user->getFirstMediaUrl('avatar', 'thumb')) !!}');
                @endif
            },
            accept: function(file, done) {
                dzAccept(file, done, this.element, "{!! config('medialibrary.icons_folder') !!}");
            },
            sending: function(file, xhr, formData) {
                dzSending(this, file, formData, '{!! csrf_token() !!}');
            },
            maxfilesexceeded: function(file) {
                dz_user_avatar[0].mockFile = '';
                dzMaxfile(this, file);
            },
            complete: function(file) {
                dzComplete(this, file, user_avatar, dz_user_avatar[0].mockFile);
                dz_user_avatar[0].mockFile = file;
            },
            removedfile: function(file) {
                dzRemoveFile(file, user_avatar, '{!! url('users/remove-media') !!}',
                    'avatar', '{!! isset($user) ? $user->id : 0 !!}', '{!! url('uploads/clear') !!}',
                    '{!! csrf_token() !!}');
            }
        });
        dz_user_avatar[0].mockFile = user_avatar;
        dropzoneFields['avatar'] = dz_user_avatar;
    </script>
@endprepend

@if ($customFields)
    {{-- Custom Fields Section --}}
    <div class="col-12 mt-3">
        <p class="text-uppercase text-muted mb-3"
            style="font-size:11px;letter-spacing:.5px;border-bottom:1px solid #eee;padding-bottom:8px">
            {!! trans('lang.custom_field_plural') !!}
        </p>
        <style>
            /* Override vendor custom field layout to match main fields */
            .cf-wrap {
                display: flex;
                flex-wrap: wrap;
                margin: 0 -12px;
            }

            .cf-wrap .column {
                flex: 0 0 50%;
                max-width: 50%;
                padding: 0 12px;
                box-sizing: border-box;
            }

            .cf-wrap .form-group {
                display: flex;
                flex-direction: row;
                align-items: flex-start;
                margin-bottom: 1rem;
            }

            .cf-wrap .form-group label {
                flex: 0 0 33.333%;
                max-width: 33.333%;
                text-align: right;
                padding-right: 10px;
                padding-top: 7px;
                font-weight: 600;
                font-size: 14px;
                margin-bottom: 0;
                color: #495057;
            }

            .cf-wrap .form-group>.form-control,
            .cf-wrap .form-group>.note-editor,
            .cf-wrap .form-group>.input-group {
                flex: 1;
                min-width: 0;
            }

            /* textarea / summernote full width */
            .cf-wrap .form-group.cf-full {
                flex-wrap: wrap;
            }

            .cf-wrap .form-group.cf-full label {
                flex: 0 0 16.666%;
                max-width: 16.666%;
            }

            .cf-wrap .form-group.cf-full>.form-control,
            .cf-wrap .form-group.cf-full>.note-editor {
                flex: 1;
            }

            /* vendor textarea template uses col-sm-12 — force full row */
            .cf-wrap .column .form-group.col-sm-12,
            .cf-wrap .column .col-sm-12 {
                flex: 0 0 100% !important;
                max-width: 100% !important;
            }

            /* full-width column from generateCustomField */
            .cf-wrap .column-full {
                flex: 0 0 100% !important;
                max-width: 100% !important;
            }

            .cf-wrap .column-full .form-group label {
                flex: 0 0 16.666%;
                max-width: 16.666%;
            }
        </style>
        <div class="cf-wrap">{!! $customFields !!}</div>
        <script>
            function fixCfWrapTextareas() {
                $('.cf-wrap .column').each(function() {
                    if ($(this).find('textarea, .note-editor').length) {
                        $(this).css({
                            flex: '0 0 100%',
                            maxWidth: '100%'
                        });
                        $(this).find('.form-group').addClass('cf-full');
                        $(this).find('.note-editor').css('width', '100%');
                    }
                });
            }
            $(function() {
                fixCfWrapTextareas();
                // re-run after summernote initializes
                $(document).on('summernote.init', function() {
                    fixCfWrapTextareas();
                });
                // fallback: run again after all scripts settle
                setTimeout(fixCfWrapTextareas, 300);
            });
        </script>
    </div>
@endif

{{-- Submit --}}
<div class="col-12 border-top pt-3 mt-3 d-flex justify-content-end" style="gap:8px">
    <a href="{!! route('users.index') !!}" class="btn btn-default">
        <i class="fas fa-undo mr-1"></i>{{ trans('lang.cancel') }}
    </a>
    <button type="submit" class="btn bg-{{ setting('theme_color', 'primary') }} text-white">
        <i class="fas fa-save mr-1"></i>{{ trans('lang.save') }} {{ trans('lang.user') }}
    </button>
</div>
