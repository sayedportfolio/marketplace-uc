<?php

namespace App\DataTables;

use App\Models\EProvider;
use Yajra\DataTables\DataTableAbstract;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder;
use Yajra\DataTables\Services\DataTable;

class PendingVendorDataTable extends DataTable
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
            ->addColumn('checkbox', function ($vendor) {
                return '<input type="checkbox" class="pending-row-check" value="' . $vendor->id . '" style="width:16px;height:16px;cursor:pointer">';
            })
            ->editColumn('image', function ($vendor) {
                return getMediaColumn($vendor, 'image');
            })
            ->editColumn('name', function ($vendor) {
                return $vendor->name;
            })
            ->editColumn('email', function ($vendor) {
                return $vendor->users->first()->email ?? 'N/A';
            })
            ->editColumn('phone_number', function ($vendor) {
                return $vendor->phone_number ?? 'N/A';
            })
            ->editColumn('business_type', function ($vendor) {
                return ucfirst($vendor->e_provider_type->name ?? 'N/A');
            })
            ->editColumn('categories', function ($vendor) {
                $categories = $vendor->categories->pluck('name')->toArray();
                return implode(', ', $categories);
            })
            ->editColumn('created_at', function ($vendor) {
                return getDateColumn($vendor, 'created_at');
            })
            ->addColumn('action', function ($vendor) {
                return '
                    <div class="d-flex" style="gap:4px">
                        <button class="btn btn-sm dt-action-view view-details" data-id="' . $vendor->id . '" title="View Details">
                            <i class="fa fa-eye"></i>
                        </button>
                        <button class="btn btn-sm dt-action-success quick-approve" data-id="' . $vendor->id . '" title="Approve">
                            <i class="fa fa-check"></i>
                        </button>
                        <button class="btn btn-sm dt-action-delete quick-reject" data-id="' . $vendor->id . '" title="Reject">
                            <i class="fa fa-times"></i>
                        </button>
                    </div>';
            })
            ->rawColumns(array_merge($columns, ['action']));

        return $dataTable;
    }

    /**
     * Get columns.
     *
     * @return array
     */
    protected function getColumns()
    {
        return [
            [
                'data' => 'checkbox',
                'title' => '<input type="checkbox" id="select-all-pending" style="width:16px;height:16px;cursor:pointer">',
                'searchable' => false,
                'orderable' => false,
                'exportable' => false,
                'printable' => false,
                'width' => '30px',
            ],
            [
                'data' => 'image',
                'title' => 'Image',
                'searchable' => false,
                'orderable' => false,
                'exportable' => false,
                'printable' => false,
            ],
            [
                'data' => 'name',
                'title' => 'Provider Name',
            ],
            [
                'data' => 'email',
                'title' => 'Email',
                'searchable' => true,
            ],
            [
                'data' => 'phone_number',
                'title' => 'Phone',
            ],
            [
                'data' => 'business_type',
                'title' => 'Business Type',
            ],
            [
                'data' => 'categories',
                'title' => 'Service Categories',
                'searchable' => false,
                'orderable' => false,
            ],
            [
                'data' => 'created_at',
                'title' => 'Applied On',
            ],
            [
                'data' => 'action',
                'title' => 'Actions',
                'searchable' => false,
                'orderable' => false,
                'exportable' => false,
                'printable' => false,
                'width' => '120px',
            ],
        ];
    }

    /**
     * Get query source of dataTable.
     *
     * @param EProvider $model
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function query(EProvider $model)
    {
        return $model->newQuery()
            ->with(['eProviderType', 'users', 'categories'])
            ->where('verification_status', 'pending')
            ->select('e_providers.*');
    }

    /**
     * Optional method if you want to use html builder.
     *
     * @return Builder
     */
    public function html()
    {
        return $this->builder()
            ->setTableId('pendingvendordatatable-table')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->parameters(array_merge(
                config('datatables-buttons.parameters'),
                [
                    'order' => [[6, 'desc']],
                    'language' => json_decode(
                        file_get_contents(base_path('resources/lang/' . app()->getLocale() . '/datatable.json')),
                        true
                    ),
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
        return 'pending_providers_' . time();
    }
}

