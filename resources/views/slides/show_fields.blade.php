{{-- Image Row --}}
<div class="row mb-3">
    <div class="col-12">
        @if ($slide->hasMedia('image'))
            <img src="{{ $slide->getFirstMediaUrl('image', 'thumb') }}" alt="Slide Image" class="img-fluid rounded"
                style="max-height:260px;object-fit:cover;width:100%">
        @else
            <div class="text-center text-muted py-4" style="background:#f8f9fa;border-radius:6px">
                <i class="fas fa-image fa-4x mb-2" style="color:#ced4da"></i>
                <p class="mb-0" style="font-size:13px">No image uploaded</p>
            </div>
        @endif
    </div>
</div>

{{-- Details Table --}}
<div class="row">
    <div class="col-12">
        <div style="border-radius:0 0 8px 8px;overflow:hidden">
            <table class="table table-sm table-bordered mb-0"
                style="border-bottom-left-radius:8px;border-bottom-right-radius:8px">er:1px solid #dee2e6">
                <table class="table table-sm table-bordered mb-0" style="border:none">
                    <tbody>
                        <tr>
                            <th style="width:25%;background:#f8f9fa">{{ trans('lang.slide_order') }}</th>
                            <td>{{ $slide->order ?? '-' }}</td>
                            <th style="width:25%;background:#f8f9fa">{{ trans('lang.slide_enabled') }}</th>
                            <td>
                                @if ($slide->enabled)
                                    <span class="badge badge-success px-2 py-1">{{ trans('lang.yes') }}</span>
                                @else
                                    <span class="badge badge-secondary px-2 py-1">{{ trans('lang.no') }}</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th style="background:#f8f9fa">{{ trans('lang.slide_text') }}</th>
                            <td>{{ $slide->text ?? '-' }}</td>
                            <th style="background:#f8f9fa">{{ trans('lang.slide_button') }}</th>
                            <td>{{ $slide->button ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th style="background:#f8f9fa">{{ trans('lang.slide_text_position') }}</th>
                            <td><code style="font-size:12px">{{ $slide->text_position ?? '-' }}</code></td>
                            <th style="background:#f8f9fa">{{ trans('lang.slide_image_fit') }}</th>
                            <td><code style="font-size:12px">{{ $slide->image_fit ?? '-' }}</code></td>
                        </tr>
                        <tr>
                            <th style="background:#f8f9fa">{{ trans('lang.slide_text_color') }}</th>
                            <td>
                                @if ($slide->text_color)
                                    <span class="d-inline-flex align-items-center" style="gap:6px">
                                        <span
                                            style="display:inline-block;width:16px;height:16px;border-radius:3px;background:{{ $slide->text_color }};border:1px solid #dee2e6"></span>
                                        <code style="font-size:12px">{{ $slide->text_color }}</code>
                                    </span>
                                @else
                                    -
                                @endif
                            </td>
                            <th style="background:#f8f9fa">{{ trans('lang.slide_button_color') }}</th>
                            <td>
                                @if ($slide->button_color)
                                    <span class="d-inline-flex align-items-center" style="gap:6px">
                                        <span
                                            style="display:inline-block;width:16px;height:16px;border-radius:3px;background:{{ $slide->button_color }};border:1px solid #dee2e6"></span>
                                        <code style="font-size:12px">{{ $slide->button_color }}</code>
                                    </span>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th style="background:#f8f9fa">{{ trans('lang.slide_background_color') }}</th>
                            <td>
                                @if ($slide->background_color)
                                    <span class="d-inline-flex align-items-center" style="gap:6px">
                                        <span
                                            style="display:inline-block;width:16px;height:16px;border-radius:3px;background:{{ $slide->background_color }};border:1px solid #dee2e6"></span>
                                        <code style="font-size:12px">{{ $slide->background_color }}</code>
                                    </span>
                                @else
                                    -
                                @endif
                            </td>
                            <th style="background:#f8f9fa">{{ trans('lang.slide_indicator_color') }}</th>
                            <td>
                                @if ($slide->indicator_color)
                                    <span class="d-inline-flex align-items-center" style="gap:6px">
                                        <span
                                            style="display:inline-block;width:16px;height:16px;border-radius:3px;background:{{ $slide->indicator_color }};border:1px solid #dee2e6"></span>
                                        <code style="font-size:12px">{{ $slide->indicator_color }}</code>
                                    </span>
                                @else
                                    -
                                @endif
                    </tbody>
                </table>
        </div>
    </div>
</div>
</div>
</div>
</div>div>
</div>
