<?php

namespace App\Http\Requests\Settings;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AiSettingsUpdateRequest extends FormRequest
{
    /**
     * Normalize the comma-separated models to "first, second".
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('ai_model'))) {
            $models = User::splitAiModels($this->input('ai_model'));

            $this->merge(['ai_model' => $models === [] ? null : implode(', ', $models)]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'ai_url' => ['nullable', 'url:https', 'max:255'],
            'ai_model' => ['nullable', 'string', 'max:255'],
            'ai_api_key' => ['nullable', 'string', 'max:500'],
            'remove_ai_api_key' => ['nullable', 'boolean'],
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
            'ai_url.url' => __('The URL must be a valid https address.'),
        ];
    }
}
