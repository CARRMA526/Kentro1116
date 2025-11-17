<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoleUpdateRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name'        => ['required','string','max:100', Rule::unique('roles','name')->ignore($this->role->id)],
            'permissions' => ['array'],
            'permissions.*' => ['integer','exists:permissions,id'],
        ];
    }
}