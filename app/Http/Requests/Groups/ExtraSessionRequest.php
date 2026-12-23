<?php

namespace App\Http\Requests\Groups;

use App\Models\ClassSession;
use App\Models\Group;
use App\Rules\Groups\SessionSlotIsFree;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class ExtraSessionRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Group $group */
        $group = $this->route('group');

        return [
            'date' => ['required', Rule::date()->format('Y-m-d')->afterOrEqual(Carbon::today())],
            'start_time' => ['bail', 'required', 'date_format:H:i', new SessionSlotIsFree($group, $this->postponedSession())],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ];
    }

    /**
     * The session being postponed; null when a new one-off session is added.
     */
    protected function postponedSession(): ?ClassSession
    {
        return null;
    }
}
