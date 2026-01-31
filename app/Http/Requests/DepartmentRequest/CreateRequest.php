<?php

namespace App\Http\Requests\DepartmentRequest;

use Illuminate\Foundation\Http\FormRequest;

class CreateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'department_name' => 'required|string|max:255|unique:departments,department_name',
            'status' => 'required|boolean|in:0,1',
        ];
    }

    public function messages()
    {
        return[
            'department_name.required' => 'The department name field is required.',
            'department_name.unique' => 'The department name has already been taken.',
            'status.required' => 'The status field is required.',
            'status.in' => 'The selected status is invalid. Allowed values are 0 (inactive) and 1 (active).',
        ];
    }
}
