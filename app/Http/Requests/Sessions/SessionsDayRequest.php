<?php

namespace App\Http\Requests\Sessions;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class SessionsDayRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'date' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    /**
     * The requested day, or today when none was asked for.
     */
    public function day(): Carbon
    {
        $date = $this->validated('date');

        return is_string($date) ? Carbon::parse($date)->startOfDay() : Carbon::today();
    }
}
