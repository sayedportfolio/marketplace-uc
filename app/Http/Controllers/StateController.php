<?php

namespace App\Http\Controllers;

use App\DataTables\StateDataTable;
use App\Models\State;
use Illuminate\Http\Request;
use Flash;

class StateController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:states.index')->only('index');
        $this->middleware('permission:states.create')->only(['create', 'store']);
        $this->middleware('permission:states.edit')->only(['edit', 'update']);
        $this->middleware('permission:states.destroy')->only('destroy');
    }

    public function index(StateDataTable $dataTable)
    {
        return $dataTable->render('geography.states.index', ['dataTable' => $dataTable]);
    }

    public function create()
    {
        return view('geography.states.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100|unique:states,name',
            'code' => 'required|string|max:10|unique:states,code',
            'is_active' => 'nullable|in:0,1',
        ]);

        State::create(array_merge($request->except('is_active'), [
            'is_active' => (bool) $request->input('is_active', 0),
        ]));

        Flash::success('State created successfully.');
        return redirect()->route('states.index');
    }

    public function edit(State $state)
    {
        return view('geography.states.edit', compact('state'));
    }

    public function update(Request $request, State $state)
    {
        $request->validate([
            'name' => 'required|string|max:100|unique:states,name,' . $state->id,
            'code' => 'required|string|max:10|unique:states,code,' . $state->id,
            'is_active' => 'nullable|in:0,1',
        ]);

        $state->update(array_merge($request->except('is_active'), [
            'is_active' => (bool) $request->input('is_active', 0),
        ]));

        Flash::success('State updated successfully.');
        return redirect()->route('states.index');
    }

    public function destroy(State $state)
    {
        if ($state->districts()->count() > 0) {
            Flash::error('Cannot delete state with districts.');
            return redirect()->route('states.index');
        }

        $state->delete();
        Flash::success('State deleted successfully.');
        return redirect()->route('states.index');
    }
}
