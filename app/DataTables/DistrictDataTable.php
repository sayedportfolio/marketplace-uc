<?php

namespace App\DataTables;

use App\Models\District;
use Barryvdh\DomPDF\Facade as PDF;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder;
use Yajra\DataTables\Services\DataTable;

class DistrictDataTable extends DataTable
{
    public function dataTable($query)
    {
        $dataTable = new EloquentDataTable($query);
        return $dataTable
            ->editColumn('state.name', function ($district) {
                return '<span class="badge badge-info">' . e($district->state->name) . '</span>';
            })
            ->editColumn('is_active', function ($district) {
                return $district->is_active
                    ? '<span class="badge badge-success">Active</span>'
                    : '<span class="badge badge-secondary">Inactive</span>';
            })
            ->editColumn('cities_count', function ($district) {
                return $district->cities_count ?? 0;
            })
            ->addColumn('action', 'geography.districts.datatables_actions')
            ->rawColumns(['state.name', 'is_active', 'action']);
    }

    protected function getColumns()
    {
        return [
            ['data' => 'id',           'title' => '#'],
            ['data' => 'name',         'title' => 'District Name'],
            ['data' => 'state.name',   'name' => 'state.name', 'title' => 'State'],
            ['data' => 'cities_count', 'title' => 'Cities', 'searchable' => false],
            ['data' => 'is_active',    'title' => 'Status', 'searchable' => false],
        ];
    }

    public function query(District $model)
    {
        return $model->newQuery()->with('state')->withCount('cities')->select('districts.*');
    }

    public function html(): Builder
    {
        return $this->builder()
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->addAction(['width' => '80px', 'printable' => false, 'responsivePriority' => '100'])
            ->parameters(array_merge(
                config('datatables-buttons.parameters'),
                ['language' => json_decode(file_get_contents(base_path('resources/lang/' . app()->getLocale() . '/datatable.json')), true)]
            ));
    }

    public function pdf()
    {
        $data = $this->getDataForPrint();
        $pdf = PDF::loadView($this->printPreview, compact('data'));
        return $pdf->download($this->filename() . '.pdf');
    }

    protected function filename(): string
    {
        return 'districts_datatable_' . time();
    }
}
