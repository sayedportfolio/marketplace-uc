<?php

namespace App\DataTables;

use App\Models\City;
use Barryvdh\DomPDF\Facade as PDF;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder;
use Yajra\DataTables\Services\DataTable;

class CityDataTable extends DataTable
{
    public function dataTable($query)
    {
        $dataTable = new EloquentDataTable($query);
        return $dataTable
            ->editColumn('district.name', function ($city) {
                return e($city->district->name);
            })
            ->editColumn('district.state.name', function ($city) {
                return '<span class="badge badge-info">' . e($city->district->state->name) . '</span>';
            })
            ->editColumn('is_active', function ($city) {
                return $city->is_active
                    ? '<span class="badge badge-success">Active</span>'
                    : '<span class="badge badge-secondary">Inactive</span>';
            })
            ->addColumn('action', 'geography.cities.datatables_actions')
            ->rawColumns(['district.state.name', 'is_active', 'action']);
    }

    protected function getColumns()
    {
        return [
            ['data' => 'id',                  'title' => '#'],
            ['data' => 'name',                'title' => 'City Name'],
            ['data' => 'district.name',       'name' => 'district.name',       'title' => 'District'],
            ['data' => 'district.state.name', 'name' => 'district.state.name', 'title' => 'State'],
            ['data' => 'is_active',           'title' => 'Status', 'searchable' => false],
        ];
    }

    public function query(City $model)
    {
        return $model->newQuery()->with(['district.state'])->select('cities.*');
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
        return 'cities_datatable_' . time();
    }
}
