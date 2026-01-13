<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAttachmentRequest extends FormRequest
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
            'attachment_id' => 'required|exists:attachments,attachment_id',
            'file_name' => 'string',
            'file_type' => 'string',
            'file_size' => 'integer',
            'file_path' => 'string',
            'attachment_type' => 'string'
        ];
    }
    public function messages()
    {
        return [
            'attachment_id.required' => 'Attachment ID is required',
            'attachment_id.exists' => 'Attachment ID must exist in the attachments table',
            'file_name.string' => 'File name must be a string',
            'file_type.string' => 'File type must be a string',
            'file_size.integer' => 'File size must be an integer',
            'file_path.string' => 'File path must be a string',
            'attachment_type.string' => 'Attachment type must be a string',
        ];
    }
}
