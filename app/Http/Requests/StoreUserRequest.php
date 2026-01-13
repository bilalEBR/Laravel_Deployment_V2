<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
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
            //
            'hotel_id' => 'required|exists:hotels,hotel_id',
            'role_id' => 'required|exists:roles,role_id',
            'user_name' => 'required|string|max:255|unique:users,user_name',
            'password' => 'required|string|max:255',
            'phone_number' => 'required|integer|unique:users,phone_number',
            'profile_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'profile_picture_url' => 'required|string',
            'status' => 'required|integer',
            // Attachment
            'file_name' => 'required|string',
            'file_type' => 'required|string',
            'file_size' => 'required|integer',
            'file_path' => 'required|string',
            'attachment_type' => 'required|string',
        ];
    }
    public function messages(){
        return [
            'hotel_id.required' => 'Hotel ID is required',
            'role_id.required' => 'Role ID is required',
            'user_name.required' => 'User Name is required',
            'password.required' => 'Password is required',
            'phone_number.required' => 'Phone Number is required',
            'profile_name.required' => 'Profile Name is required',
            'email.required' => 'Email is required',
            'profile_picture_url.required' => 'Profile Picture URL is required',
            'status.required' => 'Status is required',
            // Attachment
            'file_name.required' => 'File Name is required',
            'file_type.required' => 'File Type is required',
            'file_size.required' => 'File Size is required',
            'file_path.required' => 'File Path is required',
            'attachment_type.required' => 'Attachment Type is required',
        ];
    }
}
