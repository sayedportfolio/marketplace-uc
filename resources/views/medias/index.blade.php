@extends('layouts.app')

@section('content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">{{ trans('lang.media_plural') }}<span class="ch-sep">|</span><small
                            class="ch-sub">{{ trans('lang.media_desc') }}</small></h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}"><i
                                    class="fas fa-tachometer-alt mr-1"></i>{{ trans('lang.dashboard') }}</a></li>
                        <li class="breadcrumb-item active">{{ trans('lang.media_plural') }}</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="content">
        <div class="clearfix"></div>
        @include('flash::message')

        @can('medias.create')
            <div class="card">
                <div class="card-header" style="display:flex;align-items:center;justify-content:space-between">
                    <div style="display:flex;align-items:center;gap:8px">
                        <i class="fas fa-upload" style="color:var(--primary)"></i>
                        <span style="font-weight:600;font-size:14px">{{ trans('lang.media_create') }}</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;margin-left:auto">
                        <small class="text-muted">Collection:</small>
                        <select id="uploadCollection"
                            style="height:30px;padding:0 8px;border:1px solid #ced4da;border-radius:4px;font-size:13px;min-width:130px;background:#fff">
                            <option value="default">Default</option>
                        </select>
                    </div>
                </div>
                <div class="card-body p-3">
                    <div id="mediaDropzone" class="dropzone"
                        style="border:2px dashed #ced4da;border-radius:6px;background:#f8f9fa;min-height:130px;padding:20px;text-align:center;width:100%">
                        <div class="dz-message" data-dz-message style="margin:0;padding:10px 0;text-align:center;width:100%">
                            <i class="fas fa-cloud-upload-alt fa-2x mb-2" style="color:var(--primary);display:block"></i>
                            <span>Drag &amp; drop files here, or <strong>click to browse</strong></span>
                            <br><br>
                            <small class="text-muted">Formats: <strong>JPEG, PNG, JPG, GIF, SVG</strong> &nbsp;&bull;&nbsp; Max:
                                <strong>2 MB</strong></small>
                        </div>
                    </div>
                    <div id="dz-error-media" class="alert alert-danger mt-2 py-1 px-2" style="display:none;font-size:12px">
                    </div>
                </div>
            </div>
        @endcan

        <div class="card">
            <div class="card-header" style="display:flex;align-items:center;justify-content:space-between">
                <div style="display:flex;align-items:center;gap:8px">
                    <i class="fas fa-photo-video" style="color:var(--primary)"></i>
                    <span style="font-weight:600;font-size:14px">{{ trans('lang.media_table') }}</span>
                </div>
                <div style="display:flex;align-items:center;gap:6px;margin-left:auto">
                    <select id="filterCollection"
                        style="height:30px;padding:0 8px;border:1px solid #ced4da;border-radius:4px;font-size:13px;min-width:130px;background:#fff">
                        <option value="">All Collections</option>
                    </select>
                    <div class="btn-group btn-group-sm" id="resizeItems">
                        <button type="button" data-size="2" class="btn btn-default" title="Small"><i
                                class="fas fa-th"></i></button>
                        <button type="button" data-size="3" class="btn btn-primary" title="Medium"><i
                                class="fas fa-th-large"></i></button>
                        <button type="button" data-size="4" class="btn btn-default" title="Large"><i
                                class="fas fa-square"></i></button>
                    </div>
                    <button type="button" class="btn btn-default btn-sm" id="refreshMedia"><i
                            class="fas fa-sync-alt"></i></button>
                </div>
            </div>
            <div class="card-body" style="background:#f8f9fa;min-height:200px">
                <div class="row" id="mediaGrid">
                    <div class="col-12 text-center py-5">
                        <i class="fas fa-spinner fa-spin fa-2x text-muted"></i>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <div class="modal fade" id="deleteMediaModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <div class="modal-header">
                    <h6 class="modal-title">Delete Media</h6>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0">Are you sure you want to delete this file?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger btn-sm" id="confirmDelete">Delete</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('css_lib')
    <link rel="stylesheet" href="{{ asset('vendor/dropzone/min/dropzone.min.css') }}">
    <style>
        #mediaDropzone .dz-message {
            margin: 0 !important;
            text-align: center !important;
            width: 100% !important;
        }

        .mcard {
            background: #fff;
            border-radius: 6px;
            border: 2px solid #e9ecef;
            transition: border-color .15s;
            box-shadow: 0 1px 3px rgba(0, 0, 0, .08);
            overflow: hidden;
        }

        .mcard:hover {
            border-color: #adb5bd;
        }

        .mcard img {
            width: 100%;
            height: 120px;
            object-fit: cover;
            display: block;
            background: #e9ecef;
        }

        .mcard-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 5px 8px;
            background: #fff;
            gap: 4px;
        }

        .mcard-footer .mcard-name {
            flex: 1;
            min-width: 0;
        }

        .mcard-footer .mcard-name small {
            display: block;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            font-size: 12px;
        }

        .mcard-footer .mcard-del {
            flex-shrink: 0;
            visibility: hidden;
        }

        .mcol:hover .mcard-del {
            visibility: visible;
        }
    </style>
@endpush

@push('scripts_lib')
    <script src="{{ asset('vendor/dropzone/min/dropzone.min.js') }}"></script>
@endpush

@push('scripts')
    <script>
        Dropzone.autoDiscover = false;
        var currentDeleteUuid = null;
        var currentColSize = 3;
        var mediaDropzone = null;

        @can('medias.create')
            mediaDropzone = new Dropzone('#mediaDropzone', {
                url: "{{ url('uploads/store') }}",
                paramName: 'file',
                maxFilesize: 2,
                acceptedFiles: 'image/jpeg,image/png,image/jpg,image/gif,image/svg+xml',
                dictInvalidFileType: 'Unsupported format. Allowed: JPEG, PNG, JPG, GIF, SVG.',
                dictFileTooBig: 'File too large. Max allowed: 2MB.',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                params: function() {
                    return {
                        uuid: generateUUID(),
                        field: $('#uploadCollection').val() || 'default'
                    };
                },
                success: function(file, response) {
                    var dz = this;
                    setTimeout(function() {
                        dz.removeFile(file);
                        loadMedia($('#filterCollection').val());
                    }, 1200);
                },
                error: function(file, message) {
                    var msg = (typeof message === 'object' && message.message) ? message.message : message;
                    $('#dz-error-media').text(msg).show();
                    setTimeout(function() {
                        $('#dz-error-media').fadeOut();
                    }, 5000);
                    this.removeFile(file);
                }
            });
        @endcan

        function generateUUID() {
            return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
                var r = Math.random() * 16 | 0,
                    v = c === 'x' ? r : (r & 0x3 | 0x8);
                return v.toString(16);
            });
        }

        function loadCollections() {
            $.get("{{ url('uploads/collectionsNames') }}", function(data) {
                var cols = data.data ? Object.values(data.data) : [];
                $('#filterCollection').find('option:not(:first)').remove();
                $('#uploadCollection').empty().append('<option value="default">Default</option>');
                cols.forEach(function(c) {
                    $('#filterCollection').append('<option value="' + c.value + '">' + c.title +
                        '</option>');
                    if (c.value !== 'default') {
                        $('#uploadCollection').append('<option value="' + c.value + '">' + c.title +
                            '</option>');
                    }
                });
            });
        }

        function buildCard(item) {
            var src = item.thumb || item.url || '';
            var uuid = item.uuid || '';
            var name = $('<div>').text(item.name || '').html();
            var size = item.formated_size || '';
            return '<div class="col-sm-' + currentColSize + ' mb-3 mcol">' +
                '<div class="mcard">' +
                '<img src="' + src + '" alt="' + name + '" onerror="this.src=\'\'">' +
                '<div class="mcard-footer">' +
                '<div class="mcard-name">' +
                '<small style="font-weight:500" title="' + name + '">' + name + '</small>' +
                '<small class="text-muted">' + size + '</small>' +
                '</div>' +
                '<div class="mcard-del">' +
                '<button class="btn btn-sm btn-default text-danger delete-media-btn" data-uuid="' + uuid +
                '" title="Delete">' +
                '<i class="fas fa-trash"></i>' +
                '</button>' +
                '</div>' +
                '</div>' +
                '</div>' +
                '</div>';
        }

        function loadMedia(collection) {
            var url = "{{ url('uploads/all') }}" + (collection ? '/' + collection : '');
            var $grid = $('#mediaGrid');
            $grid.html(
                '<div class="col-12 text-center py-5"><i class="fas fa-spinner fa-spin fa-2x text-muted"></i></div>');
            $.get(url, function(data) {
                var items = data;
                if (typeof data === 'string') {
                    try {
                        items = JSON.parse(data);
                    } catch (e) {
                        items = [];
                    }
                }
                if (!items || items.length === 0) {
                    $grid.html(
                        '<div class="col-12 text-center py-5 text-muted"><i class="fas fa-images fa-3x mb-3 d-block"></i><span>No media found</span></div>'
                    );
                    return;
                }
                var arr = Array.isArray(items) ? items : Object.values(items);
                $grid.html(arr.map(buildCard).join(''));
                bindDeleteButtons();
            }).fail(function(xhr) {
                $grid.html('<div class="col-12"><div class="alert alert-danger m-3">Error loading media. Status: ' +
                    xhr.status + '</div></div>');
            });
        }

        function bindDeleteButtons() {
            $('.delete-media-btn').off('click').on('click', function() {
                currentDeleteUuid = $(this).data('uuid');
                $('#deleteMediaModal').modal('show');
            });
        }

        $('#confirmDelete').on('click', function() {
            if (!currentDeleteUuid) return;
            $.ajax({
                url: "{{ url('uploads/clear') }}",
                type: 'POST',
                data: {
                    uuid: currentDeleteUuid,
                    _token: $('meta[name="csrf-token"]').attr('content')
                },
                success: function() {
                    $('#deleteMediaModal').modal('hide');
                    loadMedia($('#filterCollection').val());
                }
            });
        });

        $('#resizeItems button').on('click', function() {
            $('#resizeItems button').removeClass('btn-primary').addClass('btn-default');
            $(this).removeClass('btn-default').addClass('btn-primary');
            currentColSize = $(this).data('size');
            $('#mediaGrid .mcol').removeClass('col-sm-2 col-sm-3 col-sm-4').addClass('col-sm-' + currentColSize);
        });

        $('#filterCollection').on('change', function() {
            loadMedia($(this).val());
        });
        $('#refreshMedia').on('click', function() {
            loadMedia($('#filterCollection').val());
        });

        $(function() {
            loadCollections();
            loadMedia('');
        });
    </script>
@endpush
