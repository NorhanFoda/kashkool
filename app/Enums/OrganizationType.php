<?php

namespace App\Enums;

enum OrganizationType: string
{
    case CENTER = 'center';
    case SCHOOL = 'school';

    public function label(): string
    {
        return __('enums.organization_type.'.$this->value);
    }

    /**
     * Options for a select or radio group in the frontend.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $type): array => ['value' => $type->value, 'label' => $type->label()],
            self::cases(),
        );
    }
}
