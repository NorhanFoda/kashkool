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
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'q' => __('messages.attributes.search'),
            'from' => __('messages.attributes.from'),
            'to' => __('messages.attributes.to'),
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

    public function search(): string
    {
        return trim((string) $this->validated('q'));
    }

    public function from(): ?string
    {
        return $this->validated('from');
    }

    public function to(): ?string
    {
        return $this->validated('to');
    }
}
