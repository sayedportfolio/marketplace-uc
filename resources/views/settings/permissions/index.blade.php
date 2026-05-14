@extends('layouts.settings.default')
@push('css_lib')
    <link rel="stylesheet" href="{{ asset('vendor/icheck-bootstrap/icheck-bootstrap.min.css') }}">
    <style>
        td.perm-col {
            text-align: center;
            vertical-align: middle;
        }

        td.perm-col input[type=checkbox] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
    </style>
@endpush
@section('settings_title', trans('lang.permission_table'))
@section('settings_content')
    @include('flash::message')
    <div class="card">
        <div class="card-header">
            <ul class="nav w-100 d-flex flex-row align-items-center" style="gap:8px;flex-wrap:nowrap">
                <li class="nav-item d-flex align-items-center" style="gap:6px;margin-right:auto">
                    <i class="fas fa-shield-alt" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">{{ trans('lang.permission_table') }}</span>
                </li>
                @can('permissions.create')
                    <li class="nav-item">
                        <a href="{{ route('permissions.create') }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> {{ trans('lang.permission_create') }}
                        </a>
                    </li>
                @endcan
                @include('layouts.right_toolbar', compact('dataTable'))
            </ul>
        </div>
        <div class="card-body">
            @include('settings.permissions.table')
            <div class="clearfix"></div>
        </div>
    </div>
@endsection

@push('scripts_lib')
    <script>
        // Roles config for building checkboxes client-side
        var permRolesConfig = @json(
            \Spatie\Permission\Models\Role::select('id', 'name')->get()->map(function ($r) {
                    return ['id' => $r->id, 'name' => $r->name];
                })->values());

        // Override renderiCheck — build checkboxes then bind handler
        function renderiCheck(tableId) {
            var $table = $('#' + tableId);
            var dtApi = $table.DataTable();

            // Map role_X → aoColumns index (handles hidden columns correctly)
            var colIndexMap = {};
            var aoColumns = dtApi.settings()[0].aoColumns;
            for (var i = 0; i < aoColumns.length; i++) {
                var mData = aoColumns[i].mData;
                if (typeof mData === 'string' && mData.indexOf('role_') === 0) {
                    colIndexMap[mData] = i;
                }
            }

            function buildCheckboxes() {
                dtApi.rows({
                    page: 'current'
                }).every(function(rowIdx) {
                    var rowData = this.data();
                    var permName = (rowData.name || '').replace(/"/g, '&quot;').replace(/'/g, '&#39;');

                    permRolesConfig.forEach(function(role) {
                        var key = 'role_' + role.id;
                        var colIdx = colIndexMap[key];
                        if (colIdx === undefined) return;

                        var val = rowData[key];
                        var checked = (val == 1 || val === true || val === '1');
                        var cellNode = dtApi.cell(rowIdx, colIdx).node();
                        if (!cellNode) return;

                        $(cellNode).html(
                            '<input type="checkbox"' + (checked ? ' checked' : '') +
                            ' class="permission"' +
                            ' data-role-id="' + role.id + '"' +
                            ' data-role-name="' + role.name + '"' +
                            ' data-perm-name="' + permName + '">'
                        );
                    });
                });
            }

            $table.on('draw.dt', buildCheckboxes);
            buildCheckboxes();

            // Bind change handler (using initICheck from datatables_js.blade.php)
            initICheck();
            $table.on('draw.dt', function() {
                initICheck();
            });
        }
    </script>
@endpush
