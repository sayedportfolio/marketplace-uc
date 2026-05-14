<?php

namespace App\DataTables;

use App\Models\Pincode;
use Yajra\DataTables\DataTableAbstract;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder;
use Yajra\DataTables\Services\DataTable;

class PincodeDataTable extends DataTable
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
        $columns = array_column($this->getColumns(), 'data');
        $dataTable = $dataTable
            ->editColumn('pincode', function ($pincode) {
                return $pincode->pincode;
            })
            ->editColumn('area_name', function ($pincode) {
                return $pincode->area_name;
            })
            ->editColumn('city', function ($pincode) {
                return $pincode->city;
            })
            ->editColumn('district', function ($pincode) {
                return $pincode->district;
            })
            ->editColumn('state', function ($pincode) {
                return $pincode->state;
            })
            ->editColumn('provider_count', function ($pincode) {
                return $pincode->providers_count ?? 0;
            })
            ->editColumn('is_active', function ($pincode) {
                return $pincode->is_active 
                    ? '<span class="badge badge-success">Active</span>' 
                    : '<span class="badge badge-secondary">Inactive</span>';
            })
            ->addColumn('action', 'pincodes.datatables_actions')
            ->rawColumns(array_merge($columns, ['action', 'is_active']));

        return $dataTable;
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
                'data' => 'pincode',
                'title' => 'Pincode',
            ],
            [
                'data' => 'area_name',
                'title' => 'Area Name',
            ],
            [
                'data' => 'city',
                'title' => 'City',
            ],
            [
                'data' => 'district',
                'title' => 'District',
            ],
            [
                'data' => 'state',
                'title' => 'State',
            ],
            [
                'data' => 'provider_count',
                'name' => 'providers_count',
                'title' => 'Provider Count',
                'searchable' => false,
                'orderable' => false,
            ],
            [
                'data' => 'is_active',
                'title' => 'Status',
                'searchable' => false,
            ],
        ];

        return $columns;
    }

    /**
     * Get query source of dataTable.
     *
     * @param Pincode $model
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function query(Pincode $model)
    {
        return $model->newQuery()
            ->withCount('providers')
            ->select("pincodes.*");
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
            ->minifiedAjax()
            ->addAction(['width' => '120px', 'printable' => false, 'responsivePriority' => '100'])
            ->parameters(array_merge(
                config('datatables-buttons.parameters'), [
                    'language' => json_decode(
                        file_get_contents(base_path('resources/lang/' . app()->getLocale() . '/datatable.json')
                        ), true)
                ]
            ));
    }

    /**
     * Get filename for export.
     *
     * @return string
     */
    protected function filename(): string
    {
        return 'pincodesdatatable_' . time();
    }
}
