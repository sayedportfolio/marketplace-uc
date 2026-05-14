<?php
/*
 * File name: EServiceReviewDataTable.php
 * Last modified: 2021.11.24 at 19:18:10
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2022
 */

namespace App\DataTables;

use App\Models\CustomField;
use App\Models\EServiceReview;
use Barryvdh\DomPDF\Facade as PDF;
use Yajra\DataTables\DataTableAbstract;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder;
use Yajra\DataTables\Services\DataTable;

class EServiceReviewDataTable extends DataTable
{
    /**
     * custom fields columns
     * @var array
     */
    public static $customFields = [];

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
            ->editColumn('updated_at', function ($eServiceReview) {
                return getDateColumn($eServiceReview, 'updated_at');
            })
            ->editColumn('user.name', function ($eServiceReview) {
                return getLinksColumnByRouteName([$eServiceReview->user], 'users.edit', 'id', 'name');
            })
            ->editColumn('e_service.name', function ($eServiceReview) {
                return getLinksColumnByRouteName([$eServiceReview->eService], 'eServices.edit', 'id', 'name');
            })
            ->editColumn('rate', function ($eServiceReview) {
                $rate = (int) $eServiceReview->rate;
                $stars = '';
                for ($i = 1; $i <= 5; $i++) {
                    $stars .= $i <= $rate
                        ? '<i class="fas fa-star text-warning" style="font-size:13px"></i>'
                        : '<i class="far fa-star text-muted" style="font-size:13px"></i>';
                }
                return '<span data-order="' . $rate . '">' . $stars . ' <small class="text-muted">(' . $rate . ')</small></span>';
            })
            ->editColumn('review', function ($eServiceReview) {
                $text = e($eServiceReview->review ?? '');
                $flagged = $eServiceReview->flagged ?? false;
                $flag = $flagged
                    ? '<span class="badge badge-danger mr-1" title="Flagged as inappropriate"><i class="fas fa-flag"></i> Flagged</span>'
                    : '';
                if (mb_strlen($text) > 100) {
                    $short = mb_substr($text, 0, 100);
                    return $flag .
                        '<span class="review-short">' . $short . '... <a href="#" class="read-more-link text-primary" style="font-size:12px">Read more</a></span>' .
                        '<span class="review-full" style="display:none">' . $text . ' <a href="#" class="read-less-link text-primary" style="font-size:12px">Show less</a></span>';
                }
                return $flag . $text;
            })
            ->addColumn('action', 'e_service_reviews.datatables_actions')
            ->rawColumns(array_merge($columns, ['action', 'rate', 'review']));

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
                'data' => 'review',
                'title' => trans('lang.e_service_review_review'),

            ],
            [
                'data' => 'rate',
                'title' => trans('lang.e_service_review_rate'),
                'searchable' => false,
            ],
            [
                'data' => 'user.name',
                'title' => trans('lang.e_service_review_user_id'),

            ],
            [
                'name' => 'eService.name',
                'data' => 'e_service.name',
                'title' => trans('lang.e_service_review_e_service_id'),

            ],
            [
                'data' => 'updated_at',
                'title' => trans('lang.e_service_review_updated_at'),
                'searchable' => false,
            ]
        ];

        $hasCustomField = in_array(EServiceReview::class, setting('custom_field_models', []));
        if ($hasCustomField) {
            $customFieldsCollection = CustomField::where('custom_field_model', EServiceReview::class)->where('in_table', '=', true)->get();
            foreach ($customFieldsCollection as $key => $field) {
                array_splice($columns, $field->order - 1, 0, [[
                    'data' => 'custom_fields.' . $field->name . '.view',
                    'title' => trans('lang.e_service_review_' . $field->name),
                    'orderable' => false,
                    'searchable' => false,
                ]]);
            }
        }
        return $columns;
    }

    /**
     * Get query source of dataTable.
     *
     * @param EServiceReview $model
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function query(EServiceReview $model)
    {
        $query = null;
        if (auth()->user()->hasRole('admin')) {
            $query = $model->newQuery()->with("user")->with("eService")->select("e_service_reviews.*");
        } else if (auth()->user()->hasRole('provider')) {
            $query = $model->newQuery()->with("user")->with("eService")
                ->join("e_services", "e_services.id", "=", "e_service_reviews.e_service_id")
                ->join("e_provider_users", "e_provider_users.e_provider_id", "=", "e_services.e_provider_id")
                ->where('e_provider_users.user_id', auth()->id())
                ->groupBy('e_service_reviews.id')
                ->select('e_service_reviews.*');
        } else if (auth()->user()->hasRole('customer')) {
            $query = $model->newQuery()->with("user")->with("eService")
                ->where('e_service_reviews.user_id', auth()->id())
                ->select('e_service_reviews.*');
        } else {
            $query = $model->newQuery()->with("user")->with("eService")->select("e_service_reviews.*");
        }

        // Apply filters from request
        if (request('filter_rate')) {
            $query->where('e_service_reviews.rate', (int) request('filter_rate'));
        }
        if (request('filter_date_from')) {
            $query->whereDate('e_service_reviews.created_at', '>=', request('filter_date_from'));
        }
        if (request('filter_date_to')) {
            $query->whereDate('e_service_reviews.created_at', '<=', request('filter_date_to'));
        }
        if (request('filter_flagged') !== null && request('filter_flagged') !== '') {
            $query->where('e_service_reviews.flagged', (bool) request('filter_flagged'));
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
            ->addAction(['width' => '80px', 'printable' => false, 'responsivePriority' => '100'])
            ->parameters(array_merge(
                config('datatables-buttons.parameters'), [
                    'language' => json_decode(
                        file_get_contents(base_path('resources/lang/' . app()->getLocale() . '/datatable.json')
                        ), true)
                ]
            ));
    }

    /**
     * Export PDF using DOMPDF
     * @return mixed
     */
    public function pdf()
    {
        $data = $this->getDataForPrint();
        $pdf = PDF::loadView($this->printPreview, compact('data'));
        return $pdf->download($this->filename() . '.pdf');
    }

    /**
     * Get filename for export.
     *
     * @return string
     */
    protected function filename(): string
    {
        return 'e_service_reviewsdatatable_' . time();
    }
}



