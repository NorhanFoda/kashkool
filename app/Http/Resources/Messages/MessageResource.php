<?php

namespace App\Http\Resources\Messages;

use App\Enums\MessageStatus;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Message
 */
class MessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'student_name' => $this->student_id === null ? null : $this->student->name,
            'guardian_name' => $this->guardian->name,
            'guardian_relation' => $this->guardian->relation,
            'guardian_phone' => $this->guardian->localPhone(),
            'created_at' => $this->created_at?->format('Y-m-d H:i'),
            'session' => $this->whenLoaded('classSession', fn (): ?array => $this->class_session_id === null ? null : [
                'id' => $this->classSession->id,
                'group_name' => $this->classSession->group->name,
                'date' => $this->classSession->date->toDateString(),
            ]),
            'body' => $this->body,
            'body_edited' => $this->body_edited,
            'can_edit_body' => in_array($this->status, [MessageStatus::PREPARED, MessageStatus::OPENED], true),
            'can_reset_body' => $this->body_edited && in_array($this->status, [MessageStatus::PREPARED, MessageStatus::OPENED], true),
            'whatsapp_url' => $this->status === MessageStatus::SKIPPED ? null : $this->whatsappUrl(),
        ];
    }
}
