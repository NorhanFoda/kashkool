<?php

namespace App\Http\Requests\Messages;

use App\Enums\MessageStatus;
use App\Enums\MessageType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ListMessagesRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', 'string'],
            'type' => ['nullable', 'string'],
        ];
    }

    /**
     * The status to filter by; anything else (including "all") means every status.
     */
    public function status(): ?MessageStatus
    {
        return MessageStatus::tryFrom((string) $this->validated('status'));
    }

    public function type(): ?MessageType
    {
        return MessageType::tryFrom((string) $this->validated('type'));
    }
}
