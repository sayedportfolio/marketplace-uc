<?php
/**
 * File name: RoleDataTable.php
 * Last modified: 2020.12.29 at 16:53:52
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2021
 */

namespace App\DataTables;

use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Yajra\DataTables\Services\DataTable;
use Yajra\DataTables\EloquentDataTable;

class RoleDataTable extends DataTable
{
    public function dataTable($query)
    {
        $dataTable = new EloquentDataTable($query);
        return $dataTable
            ->editColumn('default', function ($role) {
                return getBooleanColumn($role, 'default');
            })
            ->addColumn('action', 'settings.roles.datatables_actions')
            ->rawColumns(['action', 'default']);
    }

    public function query(Role $model)
    {
        // backtick `default` to avoid MySQL reserved keyword error in search/order
        return $model->newQuery()->select([
            'id', 'name', 'guard_name',
            DB::raw('`default`'),
        ]);
    }

    public function html()
    {
        return $this->builder()
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->addAction(['title' => trans('lang.actions'), 'width' => '80px', 'printable' => false, 'responsivePriority' => '100'])
            ->parameters(array_merge(
                config('datatables-buttons.parameters'), [
                    'language'  => json_decode(file_get_contents(base_path('resources/lang/' . app()->getLocale() . '/datatable.json')), true),
                    'order'     => [[0, 'asc']],
                    'stateSave' => false,
                ]
            ));
    }

    protected function getColumns()
    {
        return [
            [
                'data'  => 'name',
                'title' => trans('lang.role_name'),
            ],
            [
                'data'  => 'guard_name',
                'title' => trans('lang.role_guard_name'),
            ],
            [
                'data'       => 'default',
                'title'      => trans('lang.role_default'),
                'searchable' => false,
                'orderable'  => false,
            ],
        ];
    }

    protected function filename(): string
    {
        return 'rolesdatatable_' . time();
    }
}
