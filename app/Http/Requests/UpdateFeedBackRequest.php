<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFeedBackRequest extends FormRequest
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
            'item_id'=>'sometimes|exists:menu_items,item_id',
            'hotel_id'=>'sometimes|exists:hotels,hotel_id',
            'customer_name'=>'sometimes|string',
            'customer_phone'=>'sometimes|string',
            'customer_email'=>'sometimes|string',
            'comment'=>'sometimes|string',
            'rating'=>'sometimes|numeric',
            'is_annmonous'=>'sometimes|boolean',
            'is_verified'=>'sometimes|boolean',
            //
        ];
    }
    public function messages()
    {
        return [
            'item_id.required' => 'Item ID is required',
            'hotel_id.required' => 'Hotel ID is required',
            'customer_name.required' => 'Customer Name is required',
            'customer_phone.required' => 'Customer Phone is required',
            'customer_email.required' => 'Customer Email is required',
            'comment.required' => 'Comment is required',
            'rating.required' => 'Rating is required',
            'is_annmonous.required' => 'Is Annmonous is required',
            'is_verified.required' => 'Is Verified is required',
        ];
    }
}
