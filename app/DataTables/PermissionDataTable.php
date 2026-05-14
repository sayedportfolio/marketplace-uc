<?php
/*
 * File name: PermissionDataTable.php
 * Last modified: 2021.01.23 at 11:14:43
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2021
 */

namespace App\DataTables;

use App\Models\Post;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Yajra\DataTables\DataTableAbstract;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder;
use Yajra\DataTables\Services\DataTable;

class PermissionDataTable extends DataTable
{
    /**
     * Build DataTable class.
     *
     * @param mixed $query Results from query() method.
     * @return DataTableAbstract
     */
    public function dataTable($query)
    {
        $dataTable = new EloquentDataTable($query);

        $dataTable
            ->editColumn('class', function ($permission) {
                return explode('.', $permission->name)[0];
            })
            ->addColumn('action', 'settings.permissions.datatables_actions');

        // Add a dedicated column per role so each has a unique data key
        $roles = Role::select('id', 'name')->get();
        foreach ($roles as $role) {
            $roleName = $role->name;
            $dataTable->addColumn('role_' . $role->id, function ($permission) use ($roleName) {
                return $permission->roles->pluck('name')->contains($roleName) ? 1 : 0;
            });
        }

        $dataTable->rawColumns(['action']);

        return $dataTable;
    }

    /**
     * Get query source of dataTable.
     *
     * @param Post $model
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function query(Permission $model)
    {
        return $model->newQuery()->with('roles');

    }

    /**
     * Optional method if you want to use html builder.
     *
     * @return Builder
     */
    public function html()
    {
        return $this->builder()
            ->columns($this->getColumns())
            ->ajax([
                'url' => url('settings/permissions'),
                'type' => 'GET',
                'data' => 'function(d){ for(var i=0,len=d.columns.length;i<len;i++){if(!d.columns[i].search||!d.columns[i].search.value)delete d.columns[i].search;if(d.columns[i].searchable===true)delete d.columns[i].searchable;if(d.columns[i].orderable===true)delete d.columns[i].orderable;if(d.columns[i].data===d.columns[i].name)delete d.columns[i].name;}delete d.search.regex; }',
            ])
            ->addAction(['title'=>trans('lang.actions'),'width' => '80px', 'printable' => false ,'responsivePriority'=>'100'])
            ->parameters(array_merge(
                config('datatables-buttons.parameters'), [
                    'language' => json_decode(
                        file_get_contents(base_path('resources/lang/' . app()->getLocale() . '/datatable.json')
                        ), true),
                    'stateSave' => false,
                    'order' => [[0, 'asc']],
                    'colReorder' => false,
                    'fixedColumns' => false,
                    "initComplete" => "function(settings){ renderButtons(settings.sTableId); renderiCheck(settings.sTableId); }",
                ]
            ));
    }

    /**
     * Get columns.
     *
     * @return array
     */

    protected function getColumns()
    {
        $columns = [
            [
                'data' => 'name',
                'title' => trans('lang.permission_name'),
                'searchable' => true
            ],
            [
                'data' => 'class',
                'title' => trans('lang.permission_class'),
                'visible' => false,
                'className' => "hide",
                'searchable' => false
            ],
            [
                'data' => 'guard_name',
                'title' => trans('lang.permission_guard_name'),
                'searchable' => false,
            ],
        ];


        $roles = Role::select('id','name')->get();
        foreach ($roles as $role){
            $newColumn = [];
            $newColumn['data'] = 'role_' . $role->id;
            $newColumn['name'] = 'role_' . $role->id;
            $newColumn['orderable'] = false;
            $newColumn['title'] = $role->name;
            $newColumn['searchable'] = false;
            $newColumn['exportable'] = false;
            $newColumn['printable'] = false;
            $newColumn['className'] = 'perm-col';
            $newColumn['defaultContent'] = '0';
            $columns[] = $newColumn;
        }
        return $columns;
    }

    /**
     * Get filename for export.
     *
     * @return string
     */
    protected function filename(): string
    {
        return 'permissionsdatatable_' . time();
    }
}



