<?php

namespace App\Http\Requests\DepartmentRequest;

use Illuminate\Foundation\Http\FormRequest;

class ListRequest extends FormRequest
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
