<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StarshipRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'space_frame' => ['required', 'string', 'max:255'],
            'scale' => ['required', 'integer', 'min:0', 'max:999'],
            'power' => ['required', 'integer', 'min:0', 'max:999'],
            'shields' => ['required', 'integer', 'min:0', 'max:999'],
        ];
    }
}
