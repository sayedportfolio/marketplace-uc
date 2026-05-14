<?php

namespace App\DataTables;

use App\Models\EProvider;
use Yajra\DataTables\DataTableAbstract;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder;
use Yajra\DataTables\Services\DataTable;

class VendorDataTable extends DataTable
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
            ->editColumn('accepted', function ($vendor) {
                $statusMap = [
                    'pending' => '<span class="badge badge-warning">Pending</span>',
                    'accepted' => '<span class="badge badge-success">Active</span>',
                    'rejected' => '<span class="badge badge-danger">Rejected</span>',
                    'suspended' => '<span class="badge badge-secondary">Suspended</span>',
                ];
                return $statusMap[$vendor->accepted] ?? '<span class="badge badge-secondary">Unknown</span>';
            })
            ->editColumn('total_bookings', function ($vendor) {
                // TODO: Implement actual booking count when booking system is ready
                return $vendor->bookings_count ?? 0;
            })
            ->editColumn('average_rating', function ($vendor) {
                $rating = $vendor->rate ?? 0;
                return number_format($rating, 1) . ' <i class="fas fa-star text-warning"></i>';
            })
            ->addColumn('action', function ($vendor) {
                $actions = '';
                
                if ($vendor->accepted === 'accepted') {
                    $actions .= '<button class="btn btn-sm btn-warning suspend-vendor" data-id="' . $vendor->id . '" data-name="' . htmlspecialchars($vendor->name) . '">
                                    <i class="fas fa-ban"></i> Suspend
                                </button> ';
                }
                
                if ($vendor->accepted === 'suspended') {
                    $actions .= '<button class="btn btn-sm btn-success reactivate-vendor" data-id="' . $vendor->id . '" data-name="' . htmlspecialchars($vendor->name) . '">
                                    <i class="fas fa-check-circle"></i> Reactivate
                                </button> ';
                }
                
                $actions .= '<a href="' . route('eProviders.show', $vendor->id) . '" class="btn btn-sm btn-info">
                                <i class="fas fa-eye"></i> View
                            </a>';
                
                return $actions;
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
                'searchable' => true,
            ],
            [
                'data' => 'accepted',
                'title' => 'Status',
                'searchable' => false,
            ],
            [
                'data' => 'total_bookings',
                'title' => 'Total Bookings',
                'searchable' => false,
            ],
            [
                'data' => 'average_rating',
                'title' => 'Avg Rating',
                'searchable' => false,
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
        $query = $model->newQuery()
            ->with(['users'])
            ->withCount('bookings')
            ->select('e_providers.*');
        
        // Apply status filter if provided
        if (request()->has('status') && request('status') !== '') {
            $query->where('accepted', request('status'));
        }
        
        return $query;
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
            ->addAction(['width' => '180px', 'printable' => false, 'responsivePriority' => '100'])
            ->parameters(array_merge(
                config('datatables-buttons.parameters'), [
                    'order' => [[1, 'asc']],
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
        return 'providers_' . time();
    }
}
