<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $id = $this->route('user_id');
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
            'user_name' => 'required|string|max:255|unique:users,user_name,' . $id . ',user_id',
            'phone_number' => 'required|string|max:20|unique:users,phone_number,' . $id . ',user_id',
            'profile_name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $id . ',user_id',
            'password' => 'nullable|string|min:8|max:255',
            'profile_picture_url' => 'required|string',
            'status' => 'required|integer',
        ];
    }
    public function messages(){
        return [
            'user_id.required' => 'User ID is required',
            'user_name.required' => 'User Name is required',
            'phone_number.required' => 'Phone Number is required',
            'profile_name.required' => 'Profile Name is required',
            'email.required' => 'Email is required',
            'password.required' => 'Password is required',
            'profile_picture_url.required' => 'Profile Picture URL is required',
            'status.required' => 'Status is required',
        ];
    }
}
