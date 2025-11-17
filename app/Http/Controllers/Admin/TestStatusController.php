<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TestStatus;
use Illuminate\Http\Request;

class TestStatusController extends Controller
{
    public function index()
    {
        // Solo muestra la vista con el componente Livewire
        return view('admin.test-statuses.index');
    }

    // Estos métodos existen para mantener la “misma estructura”,
    // pero el CRUD lo maneja el componente Livewire.
    public function store(Request $request)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:100|unique:test_statuses,name',
            'description' => 'nullable|string',
        ]);
        TestStatus::create($data);
        return back()->with('status', 'Estado creado correctamente.');
    }

    public function update(Request $request, TestStatus $testStatus)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:100|unique:test_statuses,name,'.$testStatus->id,
            'description' => 'nullable|string',
        ]);
        $testStatus->update($data);
        return back()->with('status', 'Estado actualizado correctamente.');
    }

    public function destroy(TestStatus $testStatus)
    {
        $testStatus->delete();
        return back()->with('status', 'Estado eliminado correctamente.');
    }
}
