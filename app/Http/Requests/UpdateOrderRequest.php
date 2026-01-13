<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOrderRequest extends FormRequest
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
            'user_id' => 'required|exists:users,user_id',
            'order_note' => 'required|string',
            'order_type' => 'required|string', 
        ];
    }
    public function messages()
    {
        return [
            'user_id.required' => 'User ID is required',
            'order_note.required' => 'Order Note is required',
            'order_type.required' => 'Order Type is required',
        ];
    }
}
