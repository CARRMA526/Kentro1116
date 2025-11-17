<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WarehouseRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $warehouse = $this->route('warehouse'); // puede ser null en store

        return [
        'code'              => ['nullable','string','max:255','unique:warehouses,code,'.($this->warehouse->id ?? 'NULL')],
        'name'              => ['required','string','max:255'],
        'description'       => ['nullable','string'],
        'status'            => ['required', Rule::in(['Habilitacion','Pruebas','Produccion'])],
        'company_ids'       => ['array'],          // [1,5,9]
        'company_ids.*'     => ['integer','exists:companies,id'],
    ];
    }
}