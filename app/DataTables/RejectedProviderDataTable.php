<?php

namespace App\DataTables;

use App\Models\EProvider;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Services\DataTable;

class RejectedProviderDataTable extends DataTable
{
    public function dataTable($query)
    {
        $dataTable = new EloquentDataTable($query);
        $columns = array_column($this->getColumns(), 'data');

        return $dataTable
            ->editColumn('image', function ($provider) {
                return getMediaColumn($provider, 'image');
            })
            ->editColumn('name', function ($provider) {
                return $provider->name;
            })
            ->editColumn('email', function ($provider) {
                return $provider->users->first()->email ?? 'N/A';
            })
            ->editColumn('phone_number', function ($provider) {
                return $provider->phone_number ?? 'N/A';
            })
            ->editColumn('e_provider_type.name', function ($provider) {
                return $provider->eProviderType->name ?? 'N/A';
            })
            ->editColumn('rejection_reason', function ($provider) {
                return $provider->rejection_reason
                    ? '<span title="' . e($provider->rejection_reason) . '">' . \Str::limit($provider->rejection_reason, 60) . '</span>'
                    : '<span class="text-muted">—</span>';
            })
            ->editColumn('rejected_at', function ($provider) {
                // Use the actual rejection timestamp from rejection history, fallback to updated_at
                $latestRejection = $provider->rejections->sortByDesc('rejected_at')->first();
                return $latestRejection
                    ? getDateColumn($latestRejection, 'rejected_at')
                    : getDateColumn($provider, 'updated_at');
            })
            ->addColumn('action', function ($provider) {
                $view = '<div class="d-flex" style="gap:4px">';
                $view .= '<a href="' . route('eProviders.show', $provider->id) . '?from=rejected" class="btn btn-sm dt-action-view" data-toggle="tooltip" title="View Details"><i class="fas fa-eye"></i></a>';
                if (!$provider->can_resubmit) {
                    $view .= '<button class="btn btn-sm dt-action-success allow-resubmit-btn" data-id="' . $provider->id . '" data-toggle="tooltip" title="Allow Resubmission"><i class="fas fa-redo"></i></button>';
                }
                $view .= '</div>';
                return $view;
            })
            ->rawColumns(array_merge($columns, ['action']));
    }

    public function query(EProvider $model)
    {
        return $model->newQuery()
            ->with(['eProviderType', 'users', 'rejections'])
            ->where('verification_status', 'rejected')
            ->select('e_providers.*');
    }

    public function html()
    {
        return $this->builder()
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->addAction(['width' => '80px', 'printable' => false])
            ->parameters(array_merge(
                config('datatables-buttons.parameters'),
                [
                    'order' => [[1, 'desc']],
                    'language' => json_decode(
                        file_get_contents(base_path('resources/lang/' . app()->getLocale() . '/datatable.json')),
                        true
                    ),
                ]
            ));
    }

    protected function getColumns()
    {
        return [
            ['data' => 'image',   'title' => 'Image',         'searchable' => false, 'orderable' => false, 'exportable' => false, 'printable' => false],
            ['data' => 'name',    'title' => 'Provider Name'],
            ['data' => 'email',   'title' => 'Email'],
            ['data' => 'phone_number', 'title' => 'Phone'],
            ['data' => 'e_provider_type.name', 'name' => 'eProviderType.name', 'title' => 'Business Type'],
            ['data' => 'rejection_reason', 'title' => 'Rejection Reason', 'searchable' => false, 'orderable' => false],
            ['data' => 'rejected_at', 'title' => 'Rejected At', 'searchable' => false, 'orderable' => false],
        ];
    }

    protected function filename(): string
    {
        return 'rejected_providers_' . date('YmdHis');
    }
}

