<?php

namespace App\Http\Requests\DepartmentRequest;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $departmentId = $this->route('id'); // get route param

        return [
            'department_name' => 'required|string|max:255|unique:departments,department_name,' . $departmentId,
            'status' => 'required|in:0,1',
        ];
    }

    public function messages(): array
    {
        return [
            'department_name.required' => 'The department name field is required.',
            'department_name.unique' => 'The department name has already been taken.',
            'status.required' => 'The status field is required.',
            'status.in' => 'The selected status is invalid. Allowed values are 0 (inactive) and 1 (active).',
        ];
    }
}
