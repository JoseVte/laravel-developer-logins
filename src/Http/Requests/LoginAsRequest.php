<?php

namespace Josrom\LaravelDeveloperLogins\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginAsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return config('developer-logins.enabled', false);
    }

    public function rules(): array
    {
        return [
            'credentials' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'credentials.required' => 'The credentials field is required.',
            'credentials.string' => 'The credentials must be a valid string.',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Ensure we're not in production if configured to prevent it
        if (config('developer-logins.prevent_production', true) && app()->isProduction()) {
            abort(403, 'Developer logins are disabled in production.');
        }
    }
}
