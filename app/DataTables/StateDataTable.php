<?php

namespace App\DataTables;

use App\Models\State;
use Barryvdh\DomPDF\Facade as PDF;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder;
use Yajra\DataTables\Services\DataTable;

class StateDataTable extends DataTable
{
    public function dataTable($query)
    {
        $dataTable = new EloquentDataTable($query);
        return $dataTable
            ->editColumn('is_active', function ($state) {
                return $state->is_active
                    ? '<span class="badge badge-success">Active</span>'
                    : '<span class="badge badge-secondary">Inactive</span>';
            })
            ->editColumn('districts_count', function ($state) {
                return $state->districts_count ?? 0;
            })
            ->addColumn('action', 'geography.states.datatables_actions')
            ->rawColumns(['is_active', 'action']);
    }

    protected function getColumns()
    {
        return [
            ['data' => 'id',              'title' => '#'],
            ['data' => 'name',            'title' => 'Name'],
            ['data' => 'code',            'title' => 'Code'],
            ['data' => 'districts_count', 'title' => 'Districts', 'searchable' => false],
            ['data' => 'is_active',       'title' => 'Status', 'searchable' => false],
        ];
    }

    public function query(State $model)
    {
        return $model->newQuery()->withCount('districts')->select('states.*');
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
        return 'states_datatable_' . time();
    }
}
