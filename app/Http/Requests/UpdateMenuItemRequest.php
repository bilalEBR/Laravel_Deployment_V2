<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMenuItemRequest extends FormRequest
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
            'item_name' => 'required|array',
            'unit_price' => 'required|numeric',
            'display_order' => 'required|integer',
            'item_discount_value' => 'required|numeric',
            'item_description' => 'nullable|array',
            'item_order' => 'required|numeric',
            'item_status' => 'boolean|sometimes',
            
            // Photo upload (base64 or null)
            'photo' => 'nullable|string',
        ];
    }
    public function messages()
    {
        return [
            'item_name.required' => 'Item name is required.', 
            'unit_price.required' => 'Unit price is required.',
            'unit_price.numeric' => 'Unit price must be a number.',
            'display_order.required' => 'Display order is required.',
            'display_order.integer' => 'Display order must be an integer.',
            'item_discount_value.required' => 'Item discount value is required.',
            'item_discount_value.numeric' => 'Item discount value must be a number.',
            'item_order.required' => 'Item order is required.',
            'item_order.numeric' => 'Item order must be a number.',
            'item_status.boolean' => 'Item status must be a boolean.',
            'photo.string' => 'Photo must be a valid string.',
        ];
    }
}
