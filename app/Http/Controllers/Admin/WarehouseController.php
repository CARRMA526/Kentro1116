<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use App\Http\Requests\Admin\WarehouseRequest;

class WarehouseController extends Controller
{
    public function index()
    {
        // Sólo renderiza la vista que contiene el componente Livewire
        return view('admin.warehouses.index');
    }

    public function store(WarehouseRequest $request)
    {
        $data = $request->validated();

        // Crear almacén
        $warehouse = Warehouse::create([
            'code'              => $data['code'] ?? null,
            'name'              => $data['name'],
            'description'       => $data['description'] ?? null,
            'status'            => $data['status'] ?? null,
        ]);

        // Sincronizar N:M (si viene)
        if (isset($data['company_ids']) && is_array($data['company_ids'])) {
            // Si quieres soportar metadatos, usa: [id => ['role' => 'x']]
            $warehouse->companies()->sync($data['company_ids']);
        }

        return $this->respond(
            $warehouse->load(['companies:id,name']), 'Almacén creado correctamente.'
        );
    }

    public function update(WarehouseRequest $request, Warehouse $warehouse)
    {
        $data = $request->validated();

        $warehouse->update([
            'code'              => $data['code'] ?? $warehouse->code,
            'name'              => $data['name'] ?? $warehouse->name,
            'description'       => $data['description'] ?? $warehouse->description,
            'status'            => $data['status'] ?? $warehouse->status,
        ]);

        if (isset($data['company_ids']) && is_array($data['company_ids'])) {
            $warehouse->companies()->sync($data['company_ids']);
        }

        return $this->respond(
            $warehouse->load(['companies:id,name']),
            'Almacén actualizado correctamente.'
        );
    }

    public function destroy(Warehouse $warehouse)
    {
        if($warehouse->users()->count() > 0) {
            return back()->with('status', 'El almacén tiene usuarios asociados.');
        } else {
            $warehouse->delete();

        return $this->respond(
            null,
            'Almacén eliminado correctamente.'
        );
        }
    }

    /**
     * Respuesta amigable para JSON y para navegación normal.
     */
    protected function respond($payload, string $message, int $status = 200)
    {
        if (request()->wantsJson()) {
            return response()->json([
                'ok'        => true,
                'message'   => $message,
                'warehouse' => $payload,
            ], $status);
        }

        return back()->with('status', $message);
    }
}