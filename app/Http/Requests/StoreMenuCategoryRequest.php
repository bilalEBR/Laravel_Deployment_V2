<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMenuCategoryRequest extends FormRequest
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
            'category_name' => [
                'required',
                'array',
            ],
            'category_name.en' => [
                'required',
                'string',
                'max:255',
            ],
            'category_description' => 'nullable|array',
            'category_description.en' => 'nullable|string|max:500',
            'is_category_active' => 'boolean|sometimes'
        ];
    }

    public function messages(): array
    {
        return [
            'category_name.required' => 'Category name is required',
            'category_name.en.required' => 'Category name in English is required',
            'category_name.en.max' => 'Category name cannot exceed 255 characters',
            'category_description.en.max' => 'Category description cannot exceed 500 characters',
            'is_category_active.boolean' => 'Category active status must be a boolean',
        ];
    }
}