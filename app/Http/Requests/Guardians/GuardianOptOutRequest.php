<?php

namespace App\Http\Requests\Guardians;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GuardianOptOutRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'opted_out' => ['required', 'boolean'],
        ];
    }

    public function optedOut(): bool
    {
        return $this->boolean('opted_out');
    }
}
