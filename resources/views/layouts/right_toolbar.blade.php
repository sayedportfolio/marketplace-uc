<div class="d-flex align-items-center" style="gap:4px;flex-shrink:0">
    <div class="dropdown">
        <a class="btn btn-default btn-sm dropdown-toggle" data-toggle="dropdown" data-boundary="window" href="#"
            role="button">
            <i class="fas fa-save"></i>
            <span class="d-none d-lg-inline-block ml-1">{{ trans('lang.export') }}</span>
        </a>
        <div class="dropdown-menu dropdown-menu-right">
            <a class="dropdown-item" id="exportCsvDatatable" href="#"><i class="fas fa-file-csv mr-2"></i>CSV</a>
            <a class="dropdown-item" id="exportExcelDatatable" href="#"><i
                    class="fas fa-file-excel mr-2"></i>Excel</a>
            <div class="dropdown-divider"></div>
            <a class="dropdown-item" id="exportPdfDatatable" href="#"><i class="fas fa-file-pdf mr-2"></i>PDF</a>
        </div>
    </div>
    <div class="dropdown" id="colVisDatatable">
        <a class="btn btn-default btn-sm dropdown-toggle" data-toggle="dropdown" data-boundary="window" href="#"
            role="button">
            <i class="fas fa-eye"></i>
            <span class="d-none d-lg-inline-block ml-1">{{ trans('lang.columns') }}</span>
        </a>
        <div class="dropdown-menu dropdown-menu-right">
            @if (isset($dataTable) && $dataTable->collection)
                @foreach ($dataTable->collection as $key => $item)
                    <a class="dropdown-item" href="#" data-column="{{ $key }}">
                        <i class="fas fa-check mr-2"></i>{{ $item->title }}
                    </a>
                @endforeach
            @endif
        </div>
    </div>
    <a class="btn btn-default btn-sm" id="refreshDatatable" href="#" title="{{ trans('lang.refresh') }}">
        <i class="fas fa-sync-alt"></i>
        <span class="d-none d-lg-inline-block ml-1">{{ trans('lang.refresh') }}</span>
    </a>
    <a class="btn btn-default btn-sm" id="printDatatable" href="#" title="{{ trans('lang.print') }}">
        <i class="fas fa-print"></i>
        <span class="d-none d-lg-inline-block ml-1">{{ trans('lang.print') }}</span>
    </a>
    <a class="btn btn-default btn-sm" id="resetDatatable" href="#" title="{{ trans('lang.reset') }}">
        <i class="fas fa-undo"></i>
        <span class="d-none d-lg-inline-block ml-1">{{ trans('lang.reset') }}</span>
    </a>
</div>

@push('scripts')
    <script type="text/javascript">
        var params = [];
        var objParams = {};
        objParams = $.extend({}, params);
        objParams = $.param(objParams);

        $('#filter #selectFilter').on('select2:select', function(e) {
            $(e.params.data.element).parent('optgroup').children().each(function(element) {
                $(this)[0].selected = false;
            });
            $(e.params.data.element)[0].selected = true;
            $(this).trigger('change');
            params[$(e.params.data.element).data('key')] = $(e.params.data.element).attr('value');
            objParams = $.extend({}, params);
            objParams = $.param(objParams);
        });

        $('#filter #selectFilter').on('select2:unselect', function(e) {
            params[$(e.params.data.element).data('key')] = undefined;
            objParams = $.extend({}, params);
            objParams = $.param(objParams);
        });

        $('#filter #selectFilter').on("select2:closing", function(e) {
            window.location.href = window.location.href.split('?')[0] + "?" + objParams;
        });
    </script>
@endpush
