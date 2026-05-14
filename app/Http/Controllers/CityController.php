<?php

namespace App\Http\Controllers;

use App\DataTables\CityDataTable;
use App\Models\City;
use App\Models\District;
use App\Models\State;
use Illuminate\Http\Request;
use Flash;

class CityController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:cities.index')->only('index');
        $this->middleware('permission:cities.create')->only(['create', 'store']);
        $this->middleware('permission:cities.edit')->only(['edit', 'update']);
        $this->middleware('permission:cities.destroy')->only('destroy');
    }

    public function index(CityDataTable $dataTable)
    {
        return $dataTable->render('geography.cities.index', ['dataTable' => $dataTable]);
    }

    public function create()
    {
        $states = State::orderBy('name')->pluck('name', 'id');
        return view('geography.cities.create', compact('states'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'district_id' => 'required|exists:districts,id',
            'name' => 'required|string|max:100',
            'is_active' => 'nullable|in:0,1',
        ]);

        City::create(array_merge($request->except('is_active'), [
            'is_active' => (bool) $request->input('is_active', 0),
        ]));

        Flash::success('City created successfully.');
        return redirect()->route('cities.index');
    }

    public function edit(City $city)
    {
        $states = State::orderBy('name')->pluck('name', 'id');
        $districts = District::where('state_id', $city->district->state_id)
            ->orderBy('name')
            ->pluck('name', 'id');
        
        return view('geography.cities.edit', compact('city', 'states', 'districts'));
    }

    public function update(Request $request, City $city)
    {
        $request->validate([
            'district_id' => 'required|exists:districts,id',
            'name' => 'required|string|max:100',
            'is_active' => 'nullable|in:0,1',
        ]);

        $city->update(array_merge($request->except('is_active'), [
            'is_active' => (bool) $request->input('is_active', 0),
        ]));

        Flash::success('City updated successfully.');
        return redirect()->route('cities.index');
    }

    public function destroy(City $city)
    {
        if ($city->providers()->count() > 0) {
            Flash::error('Cannot delete city with providers.');
            return redirect()->route('cities.index');
        }

        $city->delete();
        Flash::success('City deleted successfully.');
        return redirect()->route('cities.index');
    }
}
