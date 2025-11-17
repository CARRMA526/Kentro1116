<?php


namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CompanyRequest;
use App\Models\Company;

class CompanyController extends Controller
{
    public function index()
    {
        // Renderiza la vista con el componente Livewire
        return view('admin.companies.index');
    }

    public function store(CompanyRequest $request)
    {
        $company = Company::create($request->validated());

        return $this->respond($company, 'Empresa creada correctamente.', 201);
    }

    public function update(CompanyRequest $request, Company $company)
    {
        $company->update($request->validated());

        return $this->respond($company, 'Empresa actualizada correctamente.');
    }

    public function destroy(Company $company)
    {
        if ($company->users()->count() > 0) {
            return $this->respond(null, 'La empresa tiene usuarios asociados.');
        }else{
            $company->delete();

        return $this->respond(null, 'Empresa eliminada correctamente.');
        }
        
    }

    protected function respond($payload, string $message, int $status = 200)
    {
        if (request()->wantsJson()) {
            return response()->json(['ok' => true, 'message' => $message, 'company' => $payload], $status);
        }
        return back()->with('status', $message);
    }
}
