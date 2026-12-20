<?php

namespace App\Http\Requests;

use App\Enums\SessionStatus;
use App\Models\ClassSession;
use App\Models\Group;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ExtraSessionRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', Rule::date()->format('Y-m-d')->afterOrEqual(Carbon::today())],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $date = (string) $this->input('date');
                $start = Carbon::parse((string) $this->input('start_time'))->format('H:i:s');
                $end = Carbon::parse((string) $this->input('end_time'))->format('H:i:s');

                if (ClassSession::query()->active()->overlapping($date, $start, $end)->exists()) {
                    $validator->errors()->add('start_time', __('groups.session_overlap'));

                    return;
                }

                /** @var Group $group */
                $group = $this->route('group');

                // A moved session keeps its row (it points to its makeup), and a group cannot have two rows
                // with the same date and start time. A cancelled one is brought back by AddExtraSession.
                if ($group->classSessions()->whereDate('date', $date)->where('start_time', $start)->where('status', SessionStatus::MOVED)->exists()) {
                    $validator->errors()->add('start_time', __('groups.session_exists'));
                }
            },
        ];
    }
}
