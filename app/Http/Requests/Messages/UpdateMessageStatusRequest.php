<?php

namespace App\Http\Requests\Messages;

use App\Enums\MessageStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMessageStatusRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([MessageStatus::OPENED->value, MessageStatus::SENT_MARKED->value])],
        ];
    }

    public function status(): MessageStatus
    {
        return MessageStatus::from($this->validated('status'));
    }
}
