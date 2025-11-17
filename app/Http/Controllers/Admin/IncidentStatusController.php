<?php 

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IncidentStatus;
use Illuminate\Http\Request;

class IncidentStatusController extends Controller
{
    public function index()
    {
        return view('admin.incident-statuses.index');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:100|unique:incident_statuses,name',
            'description' => 'nullable|string',
        ]);

        $status = IncidentStatus::create($data);

        return back()->with('status', 'Estado creado correctamente.');
    }

    public function update(Request $request, IncidentStatus $incidentStatus)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:100|unique:incident_statuses,name,'.$incidentStatus->id,
            'description' => 'nullable|string',
        ]);

        $incidentStatus->update($data);

        return back()->with('status', 'Estado actualizado correctamente.');
    }

    public function destroy(IncidentStatus $incidentStatus)
    {
        $incidentStatus->delete();

        return back()->with('status', 'Estado eliminado correctamente.');
    }
}