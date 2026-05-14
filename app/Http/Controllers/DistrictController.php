<?php

namespace App\Http\Controllers;

use App\DataTables\DistrictDataTable;
use App\Models\District;
use App\Models\State;
use Illuminate\Http\Request;
use Flash;

class DistrictController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:districts.index')->only('index');
        $this->middleware('permission:districts.create')->only(['create', 'store']);
        $this->middleware('permission:districts.edit')->only(['edit', 'update']);
        $this->middleware('permission:districts.destroy')->only('destroy');
    }

    public function index(DistrictDataTable $dataTable)
    {
        return $dataTable->render('geography.districts.index', ['dataTable' => $dataTable]);
    }

    public function create()
    {
        $states = State::orderBy('name')->pluck('name', 'id');
        return view('geography.districts.create', compact('states'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'state_id' => 'required|exists:states,id',
            'name' => 'required|string|max:100',
            'is_active' => 'nullable|in:0,1',
        ]);

        District::create(array_merge($request->except('is_active'), [
            'is_active' => (bool) $request->input('is_active', 0),
        ]));

        Flash::success('District created successfully.');
        return redirect()->route('districts.index');
    }

    public function edit(District $district)
    {
        $states = State::orderBy('name')->pluck('name', 'id');
        return view('geography.districts.edit', compact('district', 'states'));
    }

    public function update(Request $request, District $district)
    {
        $request->validate([
            'state_id' => 'required|exists:states,id',
            'name' => 'required|string|max:100',
            'is_active' => 'nullable|in:0,1',
        ]);

        $district->update(array_merge($request->except('is_active'), [
            'is_active' => (bool) $request->input('is_active', 0),
        ]));

        Flash::success('District updated successfully.');
        return redirect()->route('districts.index');
    }

    public function destroy(District $district)
    {
        if ($district->cities()->count() > 0) {
            Flash::error('Cannot delete district with cities.');
            return redirect()->route('districts.index');
        }

        $district->delete();
        Flash::success('District deleted successfully.');
        return redirect()->route('districts.index');
    }
}
