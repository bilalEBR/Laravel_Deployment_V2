<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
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
                'user_id'=>'required|exists:users,user_id',
                'hotel_id'=>'required|exists:hotels,hotel_id',
                'item_id'=>'required|exists:menu_items,item_id',
                'order_note'=>'required|string',
                'order_source'=>'required|in:room,table',
                'number'=>'required|string',
                'order_type'=>'required|string',
                'order_status'=>'required|string',
                'payment_method'=>'required|string',
                'payment_status'=>'required|string',
                'quantity'=>'required|numeric|min:1', 
                'subtotal_amount'=>'required|numeric', 
        ];
    }


    public function messages()
    {
        return [
            'user_id.required' => 'User ID is required',
            'hotel_id.required' => 'Hotel ID is required',
            'item_id.required' => 'Item ID is required',
            'order_note.required' => 'Order Note is required',
            'order_source.required' => 'Order Source is required',
            'number.required' => 'Number is required',
            'order_type.required' => 'Order Type is required',
            'order_status.required' => 'Order Status is required',
            'payment_method.required' => 'Payment Method is required',
            'payment_status.required' => 'Payment Status is required',
            'quantity.required' => 'Quantity is required',
            'subtotal_amount.required' => 'Subtotal Amount is required',
            'grand_amount.required' => 'Grand Amount is required',
        ];
    }
}
