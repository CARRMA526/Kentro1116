<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UserRolesUpdateRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'roles'   => ['array'],
            'roles.*' => ['integer','exists:roles,id'],
        ];
    }
}