<?php

namespace App\Http\Requests\Translation;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Store Translation Request
 * Validates data for creating new translations
 */
class StoreTranslationRequest extends FormRequest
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
                'required',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9._-]+$/', // Only alphanumeric, dots, underscores, hyphens
            ],
            'locale' => [
                'required',
                'string',
                'max:10',
                'regex:/^[a-z]{2}(_[A-Z]{2})?$/', // Format: en, en_US, fr_FR
            ],
            'content' => 'required|string',
            'tag' => [
                'nullable',
                'string',
                'max:50',
                'in:mobile,desktop,web,api,email', // Restrict to known tags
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
            'key.required' => 'Translation key is required.',
            'key.regex' => 'Translation key can only contain letters, numbers, dots, underscores, and hyphens.',
            'locale.required' => 'Locale is required.',
            'locale.regex' => 'Locale must be in format: en, en_US, fr_FR, etc.',
            'content.required' => 'Translation content is required.',
            'tag.in' => 'Tag must be one of: mobile, desktop, web, api, email.',
        ];
    }
}
