<?php

namespace App\Http\Requests\Translation;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Update Translation Request
 * Validates data for updating translations
 */
class UpdateTranslationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Authorization handled by Sanctum middleware
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'key' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9._-]+$/',
            ],
            'locale' => [
                'sometimes',
                'required',
                'string',
                'max:10',
                'regex:/^[a-z]{2}(_[A-Z]{2})?$/',
            ],
            'content' => 'sometimes|required|string',
            'tag' => [
                'nullable',
                'string',
                'max:50',
                'in:mobile,desktop,web,api,email',
            ],
            'group' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:500',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'key.regex' => 'Translation key can only contain letters, numbers, dots, underscores, and hyphens.',
            'locale.regex' => 'Locale must be in format: en, en_US, fr_FR, etc.',
            'tag.in' => 'Tag must be one of: mobile, desktop, web, api, email.',
        ];
    }
}
