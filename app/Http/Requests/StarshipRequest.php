<?php

namespace App\Http\Requests;

use App\Models\Starship;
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
            ...array_fill_keys(Starship::SYSTEMS, ['required', 'integer', 'min:0', 'max:20']),
            ...array_fill_keys(Starship::DEPARTMENTS, ['required', 'integer', 'min:0', 'max:10']),
            'scale' => ['required', 'integer', 'min:1', 'max:20'],
            'power' => ['required', 'integer', 'min:0', 'max:50'],
            'shields' => ['required', 'integer', 'min:0', 'max:30'],
            'resistance' => ['required', 'integer', 'min:0', 'max:20'],
        ];
    }
}
