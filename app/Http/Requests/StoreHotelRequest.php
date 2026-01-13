<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreHotelRequest extends FormRequest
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
     */
    public function rules(): array
    {
        return [
            'hotel_name' => [
                'required',
                'array',
                'max:255',
                'unique:hotels,hotel_name,NULL,hotel_id',
            ],
            'star_level' => 'required|numeric|min:1|max:5',
            'contact_number' => [
                'required',
                'string',
                'regex:/^\+?[0-9]{10,12}$/'
            ],
            'email' => [
                'nullable',
                'string',
                'email:rfc,dns'
            ],
            'website_url' => ['nullable','url'],
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'hotel_addressline1' => 'required|string',
            'city_id' => 'required|exists:cities,city_id',
            'hotel_description' => 'nullable|array',
            'hotel_status' => 'required|boolean',

            // Attachment
            'file_name' => 'required|string',
            'file_type' => 'required|string',
            'file_size' => 'required|integer',
            'file_path' => 'required|string',
            'attachment_type' => 'required|string',
        ];
    }
    public function messages(): array
    {
        return [
            'hotel_name.required' => 'Hotel name is required',
            'hotel_name.max' => 'Hotel name must be less than 255 characters',
            'hotel_name.unique' => 'Hotel name already in use ',
            'hotel_name.unique' => 'Hotel name must be unique',
            'star_level.required' => 'Star level is required',
            'star_level.numeric' => 'Star level must be a number',
            'star_level.min' => 'Star level must be at least 1',
            'star_level.max' => 'Star level must be at most 5',
            'contact_number.required' => 'Contact number is required',
            'contact_number.string' => 'Contact number must be a string',
            'contact_number.regex' => 'Contact number must be a valid phone number',
            'contact_number.unique' => 'Contact number must be unique',
            'email.string' => 'Email must be a string',
            'email.email' => 'Please enter a valid email address',
            'website_url.url' => 'Website URL must be a valid URL',
            'latitude.numeric' => 'Latitude must be a number', 
            'longitude.numeric' => 'Longitude must be a number', 
            'hotel_addressline1.required' => 'Hotel address line 1 is required',
            'hotel_addressline1.string' => 'Hotel address line 1 must be a string',
            'city_id.required' => 'City ID is required',
            'city_id.exists' => 'City ID must exist in the cities table',
            'hotel_status.required' => 'Hotel status is required',
            'hotel_status.boolean' => 'Hotel status must be a boolean',
            'file_name.required' => 'File name is required',
            'file_name.string' => 'File name must be a string', 
        ];
    }

    
}
