<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePostRequest extends FormRequest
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
            'title' => 'required|string|min:5',
            'body' => 'required|string|min:5',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Title is required',
            'body.required' => 'Body is required',
            'title.min' => 'Title must be at least 5 characters',
            'body.min' => 'Body must be at least 5 characters',
            'title.max' => 'Title must not be more than 255 characters',
            'body.max' => 'Body must not be more than 255 characters',
            'title.string' => 'Title must be a string',
            'body.string' => 'Body must be a string',
        ];
    }
}
