<?php

namespace App\Http\Requests\Reports;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

/**
 * The month (Y-m, this month when empty) and the optional group a monthly report is about.
 */
class ReportMonthRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'month' => ['nullable', 'date_format:Y-m'],
            'group_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'month' => __('messages.attributes.month'),
            'group_id' => __('messages.attributes.group'),
        ];
    }

    /**
     * The first day of the chosen month.
     */
    public function month(): Carbon
    {
        $month = $this->validated('month');

        return Carbon::parse((is_string($month) && $month !== '' ? $month : now()->format('Y-m')).'-01')->startOfMonth();
    }

    public function groupId(): ?int
    {
        $id = $this->validated('group_id');

        return $id === null || $id === '' ? null : (int) $id;
    }
}
