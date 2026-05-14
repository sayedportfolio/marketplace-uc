<?php

namespace App\DataTables;

use App\Models\EProvider;
use Yajra\DataTables\Services\DataTable;
use Yajra\DataTables\EloquentDataTable;

class ApprovedProviderDataTable extends DataTable
{
    /**
     * Build DataTable class.
     */
    public function dataTable($query)
    {
        $dataTable = new EloquentDataTable($query);
        $columns = array_column($this->getColumns(), 'data');

        return $dataTable
            ->editColumn('image', function ($eProvider) {
                return getMediaColumn($eProvider, 'image');
            })
            ->editColumn('name', function ($eProvider) {
                return $eProvider->name;
            })
            ->editColumn('featured', function ($eProvider) {
                return $eProvider->featured
                    ? "<span class='badge badge-success'>" . trans('lang.yes') . "</span>"
                    : "<span class='badge badge-secondary'>" . trans('lang.no') . "</span>";
            })
            ->editColumn('e_provider_type.name', function ($eProvider) {
                return $eProvider->eProviderType->name ?? 'N/A';
            })
            ->editColumn('available', function ($eProvider) {
                $available = $eProvider->available;
                return $available
                    ? "<span class='badge badge-success'>" . trans('lang.yes') . "</span>"
                    : "<span class='badge badge-danger'>" . trans('lang.no') . "</span>";
            })
            ->editColumn('updated_at', function ($eProvider) {
                return getDateColumn($eProvider);
            })
            ->addColumn('action', 'e_providers.datatables_actions')
            ->rawColumns(array_merge($columns, ['action']));
    }

    /**
     * Get query source of dataTable.
     */
    public function query(EProvider $model)
    {
        return $model->newQuery()
            ->with("eProviderType")
            ->where('verification_status', 'approved')
            ->select("e_providers.*");
    }

    /**
     * Optional method if you want to use html builder.
     */
    public function html()
    {
        return $this->builder()
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->addAction(['width' => '80px', 'printable' => false])
            ->parameters(array_merge(
                config('datatables-buttons.parameters'),
                [
                    'language' => json_decode(
                        file_get_contents(base_path('resources/lang/' . app()->getLocale() . '/datatable.json')),
                        true
                    ),
                ]
            ));
    }

    /**
     * Get columns.
     */
    protected function getColumns()
    {
        return [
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
                'data' => 'e_provider_type.name',
                'name' => 'eProviderType.name',
                'title' => 'Business Type',
            ],
            [
                'data' => 'phone_number',
                'title' => 'Phone',
            ],
            [
                'data' => 'mobile_number',
                'title' => 'Mobile',
            ],
            [
                'data' => 'available',
                'title' => 'Available',
            ],
            [
                'data' => 'featured',
                'title' => 'Featured',
            ],
            [
                'data' => 'updated_at',
                'title' => 'Updated At',
                'searchable' => false,
            ]
        ];
    }

    /**
     * Get filename for export.
     */
    protected function filename(): string
    {
        return 'approved_providers_' . date('YmdHis');
    }
}

