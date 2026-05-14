<!-- DataTables -->
<script type="text/javascript" src="{{ asset('vendor/datatables/jquery.dataTables.min.js') }}"></script>
<script type="text/javascript" src="{{ asset('vendor/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
<script type="text/javascript" src="{{ asset('vendor/datatables-buttons/js/dataTables.buttons.min.js') }}"></script>
<script type="text/javascript" src="{{ asset('vendor/datatables-buttons/js/buttons.colVis.min.js') }}"></script>
<script type="text/javascript" src="{{ asset('vendor/datatables-buttons/js/buttons.html5.min.js') }}"></script>
<script type="text/javascript" src="{{ asset('vendor/datatables-buttons/js/buttons.print.min.js') }}"></script>
<script type="text/javascript" src="{{ asset('vendor/jszip/jszip.min.js') }}"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<script type="text/javascript" src="{{ asset('vendor/datatables/buttons.server-side.js') }}"></script>
<script type="text/javascript" src="{{ asset('vendor/datatables-colreorder/js/dataTables.colReorder.min.js') }}">
</script>
<script type="text/javascript" src="{{ asset('vendor/datatables-rowgroup/js/dataTables.rowGroup.min.js') }}"></script>
<script type="text/javascript" src="{{ asset('vendor/datatables-rowgroup/js/rowGroup.bootstrap4.min.js') }}"></script>
<script type="text/javascript" src="{{ asset('vendor/datatables-fixedcolumns/js/dataTables.fixedColumns.min.js') }}">
</script>
<script type="text/javascript" src="{{ asset('vendor/datatables-fixedcolumns/js/fixedColumns.bootstrap4.min.js') }}">
</script>
<script type="text/javascript" src="{{ asset('vendor/datatables-responsive/js/dataTables.responsive.min.js') }}">
</script>
<script type="text/javascript" src="{{ asset('vendor/datatables-responsive/js/responsive.bootstrap4.min.js') }}">
</script>

<script type="text/javascript">
    function showPermToast(type, permName, message) {
        $('#perm-toast').remove();
        var bgClass = type === 'success' ? 'bg-success' : 'bg-danger';
        var icon = type === 'success' ? 'fas fa-check-circle' : 'fas fa-exclamation-circle';
        var $toast = $(
            '<div id="perm-toast" style="position:fixed;top:20px;right:20px;z-index:99999;min-width:280px;max-width:380px;border-radius:6px;overflow:hidden;box-shadow:0 4px 16px rgba(0,0,0,.18)">' +
            '<div class="' + bgClass +
            ' text-white d-flex align-items-center px-3 py-2" style="gap:8px;font-size:13px">' +
            '<i class="' + icon + '"></i>' +
            '<div><div style="font-weight:600">' + message + '</div><div style="opacity:.85;font-size:12px">' +
            permName + '</div></div>' +
            '<button type="button" onclick="$(\'#perm-toast\').remove()" style="margin-left:auto;background:none;border:none;color:#fff;font-size:16px;line-height:1;cursor:pointer">&times;</button>' +
            '</div></div>'
        );
        $('body').append($toast);
        setTimeout(function() {
            $toast.fadeOut(400, function() {
                $(this).remove();
            });
        }, 3000);
    }

    function initICheck() {
        $(document).off('change', 'input.permission');
        $(document).on('change', 'input.permission', function() {
            var checkbox = $(this);
            var roleId = checkbox.data('role-id');
            var permName = checkbox.data('perm-name');
            var isChecked = checkbox.prop('checked');
            var url = isChecked ?
                "{{ url('permissions/give-permission-to-role') }}" :
                "{{ url('permissions/revoke-permission-to-role') }}";

            $.ajax({
                method: "POST",
                url: url,
                data: {
                    _token: "{{ csrf_token() }}",
                    roleId: roleId,
                    permission: permName
                }
            }).done(function() {
                var action = isChecked ? 'Permission granted' : 'Permission revoked';
                showPermToast('success', permName, action);
            }).fail(function(xhr) {
                checkbox.prop('checked', !isChecked);
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message :
                    'Failed to update permission';
                showPermToast('danger', permName, msg);
            });
        });
    }

    function initColVis(_this, column) {
        if (column.visible()) {
            _this.addClass('text-bold');
            _this.find('i.fas').removeClass('text-light');
        } else {
            _this.removeClass('text-bold');
            _this.find('i.fas').addClass('text-light').css('opacity', '0.3');
        }
    }

    function renderButtons(tableId) {

        // Wait until DataTable is actually initialized
        var maxWait = 50; // 5 seconds max
        var waited = 0;

        function tryInit() {
            if (!$.fn.DataTable.isDataTable('#' + tableId)) {
                if (waited++ < maxWait) {
                    setTimeout(tryInit, 100);
                }
                return;
            }
            _doRenderButtons(tableId);
        }
        tryInit();
    }

    function _doRenderButtons(tableId) {

        var dtable = $("#" + tableId).DataTable();

        // Wrap table with table-responsive
        var $table = $("#" + tableId);
        if (!$table.parent().hasClass('table-responsive')) {
            $table.wrap('<div class="table-responsive"></div>');
        }

        // Hidden container for export buttons
        var $btnContainer = $('#dt-export-btns-' + tableId);
        if (!$btnContainer.length) {
            $btnContainer = $('<div style="display:none" id="dt-export-btns-' + tableId + '"></div>').appendTo('body');
        } else {
            $btnContainer.empty();
        }

        var exportCols = {
            columns: ':not(.perm-col):not([data-exportable="false"])'
        };

        var btns = new $.fn.dataTable.Buttons(dtable, {
            buttons: [{
                    extend: 'csvHtml5',
                    text: 'CSV',
                    className: 'btn-exp-csv',
                    exportOptions: exportCols
                },
                {
                    extend: 'excelHtml5',
                    text: 'Excel',
                    className: 'btn-exp-excel',
                    exportOptions: exportCols
                },
                {
                    extend: 'pdfHtml5',
                    text: 'PDF',
                    className: 'btn-exp-pdf',
                    exportOptions: exportCols
                },
                {
                    extend: 'print',
                    text: 'Print',
                    className: 'btn-exp-print',
                    exportOptions: exportCols
                }
            ]
        });

        btns.container().appendTo($btnContainer);

        $('a#exportCsvDatatable').off('click').on('click', function(e) {
            e.preventDefault();
            $btnContainer.find('.btn-exp-csv').trigger('click');
        });
        $('a#exportExcelDatatable').off('click').on('click', function(e) {
            e.preventDefault();
            $btnContainer.find('.btn-exp-excel').trigger('click');
        });
        $('a#exportPdfDatatable').off('click').on('click', function(e) {
            e.preventDefault();
            $btnContainer.find('.btn-exp-pdf').trigger('click');
        });
        $('a#printDatatable').off('click').on('click', function(e) {
            e.preventDefault();
            $btnContainer.find('.btn-exp-print').trigger('click');
        });
        $('a#refreshDatatable').off('click').on('click', function(e) {
            e.preventDefault();
            // get the live instance — try direct, then scan LaravelDataTables
            var ldt = null;
            if (window.LaravelDataTables) {
                ldt = window.LaravelDataTables[tableId];
                if (!ldt) {
                    // fallback: grab first available instance
                    var keys = Object.keys(window.LaravelDataTables);
                    if (keys.length) ldt = window.LaravelDataTables[keys[0]];
                }
            }
            if (!ldt) ldt = dtable;
            ldt.ajax.reload(null, false);
        });
        $('a#resetDatatable').off('click').on('click', function(e) {
            e.preventDefault();
            dtable.state.clear();
            window.location.reload();
        });

        // ColVis — use Bootstrap dropdown but keep open on item click
        var $colDropdown = $('#colVisDatatable');

        $colDropdown.on('hide.bs.dropdown', function(e) {
            // only close if the click was on the toggle button itself, not on items
            if ($(e.clickEvent && e.clickEvent.target).closest('.dropdown-item').length) {
                return false;
            }
        });

        $colDropdown.find('.dropdown-item').off('click').on('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            var $item = $(this);
            var colIdx = parseInt($item.data('column'));
            var column = dtable.column(colIdx);
            var newVis = !column.visible();
            column.visible(newVis);
            if (newVis) {
                $item.find('i.fas').css('opacity', '1').removeClass('text-light');
                $item.css('opacity', '1');
            } else {
                $item.find('i.fas').css('opacity', '0.25').addClass('text-light');
                $item.css('opacity', '0.5');
            }
        });

        // Init column visibility icons
        $('#colVisDatatable .dropdown-item').each(function() {
            var column = dtable.column(parseInt($(this).data('column')));
            if (column.visible()) {
                $(this).find('i.fas').css('opacity', '1').removeClass('text-light');
                $(this).css('opacity', '1');
            } else {
                $(this).find('i.fas').css('opacity', '0.25').addClass('text-light');
                $(this).css('opacity', '0.5');
            }
        });

        // Clean search input
        var searchVal = '';
        try {
            searchVal = dtable.state().search.search || '';
        } catch (e) {}
        var $filterWrap = $("#" + tableId + "_filter");
        $filterWrap.find("label").replaceWith(
            "<div class=\"input-group dt-search-group\">" +
            "<input type=\"text\" id=\"dt_search_" + tableId + "\" value=\"" + searchVal +
            "\" class=\"form-control form-control-sm\" placeholder=\"{{ trans('lang.search') }}\">" +
            "<div class=\"input-group-append\"><span class=\"input-group-text\"><i class=\"fas fa-search\"></i></span></div>" +
            "</div>"
        );
        $("#dt_search_" + tableId).on('keyup', function() {
            dtable.search(this.value).draw();
        });

        $('[data-toggle=tooltip]').tooltip();
    }

    function renderiCheck(tableId) {
        initICheck();

        $("#" + tableId).on('draw.dt', function() {
            initICheck();
        });
    }

    $(document).ready(function() {
        $.fn.dataTableExt.sErrMode = 'none';
    });
</script>
