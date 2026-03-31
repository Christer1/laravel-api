<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GeneratePromptRequest extends FormRequest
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
            'image' => 'required|file|image|mimes:jpeg,png,jpg,gif|min:1|max:10240|dimensions:min_width=100,min_height=100,max_width=10000,max_height=10000',
        ];
    }

    public function messages(): array
    {
        return [
            'image.required' => 'An image file is required',
            'image.file' => 'Image must be a file',
            'image.image' => 'Image must be an image',
            'image.mimes' => 'Image must be a jpeg, png, jpg, or gif',
            'image.min' => 'Image must be at least 1MB',
            'image.max' => 'Image must be less than 10MB',
            'image.dimensions' => 'Image must be at least 100x100 pixels and at most 10000x10000 pixels',
        ];
    }
}
