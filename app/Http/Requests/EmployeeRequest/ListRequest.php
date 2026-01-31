<?php

namespace App\Http\Requests\EmployeeRequest;

use Illuminate\Foundation\Http\FormRequest;

class ListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => 'nullable|string|max:255',
            'page' => 'nullable|integer|min:0',
            'per_page' => 'nullable|integer|min:1|max:100',
        ];
    }

    public function prepareForValidation()
    {
        $this->merge([
            'page' => $this->input('page', 0),
            'per_page' => $this->input('per_page', 10),
        ]);
    }
}
