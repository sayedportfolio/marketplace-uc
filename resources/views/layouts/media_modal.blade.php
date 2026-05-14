<div id="mediaModal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="mediaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header align-items-center" style="gap:10px">
                <div class="d-flex align-items-center" style="gap:8px;flex:1">
                    <i class="fas fa-photo-video" style="color:var(--primary)"></i>
                    <h6 class="modal-title mb-0" style="font-weight:600">{!! trans('lang.media_title') !!}</h6>
                </div>
                <div style="width:220px" id="selectCollection">
                    <select name="collection_name" id="collection_name"
                        class="form-control form-control-sm select2"></select>
                </div>
                <div id="resizeItems" class="btn-group btn-group-sm">
                    <button type="button" data-size="2" class="btn btn-default" title="Small"><i
                            class="fas fa-th"></i></button>
                    <button type="button" data-size="3" class="btn btn-primary" title="Medium"><i
                            class="fas fa-th-large"></i></button>
                    <button type="button" data-size="4" class="btn btn-default" title="Large"><i
                            class="fas fa-square"></i></button>
                </div>
                <button type="button" class="close ml-2" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" style="min-height:320px;background:#f8f9fa">
                <div class="row medias-items">
                    <div class="col-12 text-center py-5">
                        <i class="fas fa-spinner fa-spin fa-2x text-muted"></i>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-between" style="background:#f8f9fa">
                <small class="text-muted">Allowed formats: <strong>JPEG, PNG, JPG, GIF, SVG</strong> &nbsp;|&nbsp; Max
                    size: <strong>2MB</strong></small>
                <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">
                    <i class="fas fa-times mr-1"></i>{!! trans('lang.close') !!}
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script type="text/template" data-template="mediaitem">
        <div class="col-sm-3 mb-3">
            <div class="card clickble h-100" style="cursor:pointer;border:2px solid transparent;transition:border-color .15s">
                <div style="height:130px;overflow:hidden;background:#f0f0f0;display:flex;align-items:center;justify-content:center">
                    <img class="card-img" src="${src}"
                         data-name="${file_name}" data-type="${mime_type}"
                         data-size="${size}" data-uuid="${uuid}" alt="${name}"
                         style="width:100%;height:130px;object-fit:cover">
                </div>
                <div class="card-footer p-2" style="background:#fff">
                    <small class="d-block text-truncate font-weight-500" title="${name}">${name}</small>
                    <small class="text-muted">${formated_size}</small>
                </div>
            </div>
        </div>
    </script>

    <script type="text/javascript">
        var triggerButton;
        var dropzoneIndex = '';

        function initDropzone(index) {
            var dz = dropzoneFields[index][0];
            $('#mediaModal .card.clickble').off('click').on('click', function() {
                var img = $(this).find('.card-img');
                if (dz.mockFile !== '') dz.dropzone.removeFile(dz.mockFile);
                var mockFile = {
                    name: img.data('name'),
                    size: img.data('size'),
                    type: img.data('type'),
                    upload: {
                        uuid: img.data('uuid')
                    }
                };
                dz.mockFile = mockFile;
                dz.dropzone.element.children[0].value = img.data('uuid');
                dz.dropzone.options.addedfile.call(dz.dropzone, mockFile);
                dz.dropzone.options.thumbnail.call(dz.dropzone, mockFile, img.attr('src'));
                dz.dropzone.previewsContainer.lastChild.classList.add('dz-success', 'dz-complete');
                $('#mediaModal').modal('hide');
            }).on('mouseenter', function() {
                $(this).css('border-color', 'var(--primary)');
            }).on('mouseleave', function() {
                $(this).css('border-color', 'transparent');
            });
        }

        function initSelectCollection() {
            var select = $('#selectCollection #collection_name');
            select.empty();
            $.ajax({
                url: "{!! url('uploads/collectionsNames') !!}",
                type: 'GET',
                success: function(data) {
                    const collections = Object.keys(data.data).map(i => data.data[i]);
                    collections.forEach(function(coll) {
                        var selected = coll.value === dropzoneIndex ? ' selected' : '';
                        select.append('<option value="' + coll.value + '"' + selected + '>' + coll
                            .title + '</option>');
                    });
                    if (dropzoneIndex) select.val(dropzoneIndex).trigger('change');
                }
            });
        }

        $('#mediaModal #resizeItems button').on('click', function() {
            $('#mediaModal #resizeItems button').removeClass('btn-primary').addClass('btn-default');
            $(this).removeClass('btn-default').addClass('btn-primary');
            var size = $(this).data('size');
            $('#mediaModal .medias-items').find('[class*="col-sm-"]')
                .removeClass('col-sm-2 col-sm-3 col-sm-4').addClass('col-sm-' + size);
        });

        function loadMedia(url) {
            var itemTpl = $('script[data-template="mediaitem"]').text().split(/\$\{(.+?)\}/g);
            var items = [];
            var mediaItems = $('#mediaModal .medias-items');
            mediaItems.html(
                '<div class="col-12 text-center py-5"><i class="fas fa-spinner fa-spin fa-2x text-muted"></i></div>');
            $.ajax({
                url: url,
                type: 'GET',
                success: function(data, status) {
                    if (status === 'success') {
                        if (typeof data === 'string') data = JSON.parse(data);
                        data.forEach(function(item) {
                            items.push({
                                src: item.thumb || item.url || '',
                                file_name: item.file_name,
                                mime_type: item.mime_type,
                                size: item.size,
                                formated_size: item.formated_size,
                                uuid: item.uuid || (item.custom_properties != null ? item
                                    .custom_properties.uuid : ''),
                                name: item.name,
                                updated_at: item.updated_at,
                            });
                        });
                    }
                },
                error: function() {
                    mediaItems.html(
                        '<div class="col-12"><div class="alert alert-danger m-3">Error loading media. Please refresh.</div></div>'
                    );
                },
                complete: function(data, status) {
                    if (status === 'success') {
                        if (items.length === 0) {
                            mediaItems.html(
                                '<div class="col-12 text-center py-5 text-muted"><i class="fas fa-images fa-3x mb-3 d-block"></i><span>No media found</span></div>'
                            );
                        } else {
                            mediaItems.html(items.map(function(item) {
                                return itemTpl.map(render(item)).join('');
                            }));
                            initDropzone(dropzoneIndex);
                        }
                    }
                }
            });
        }

        $('#mediaModal').on('show.bs.modal', function(event) {
            triggerButton = $(event.relatedTarget);
            dropzoneIndex = triggerButton.data('dropzone');
            loadMedia("{!! url('uploads/all') !!}/" + dropzoneIndex);
            initSelectCollection();
        });

        $('#selectCollection #collection_name').on('change', function() {
            loadMedia("{!! url('uploads/all') !!}/" + $(this).val());
        });
    </script>
@endpush
