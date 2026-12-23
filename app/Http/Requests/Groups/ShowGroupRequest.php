<?php

namespace App\Http\Requests\Groups;

use App\Enums\SessionStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ShowGroupRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', 'string'],
        ];
    }

    /**
     * The session status to filter by; anything else (including "all") means every status.
     */
    public function status(): ?SessionStatus
    {
        return SessionStatus::tryFrom((string) $this->validated('status'));
    }
}
