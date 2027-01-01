<?php

namespace App\Enums;

/**
 * What a plan limits. The value is the name used in the translations.
 */
enum PlanLimit: string
{
    /** Active students only: a stopped student frees a place. */
    case STUDENTS = 'students';

    /** Active groups only: a stopped group frees a place. */
    case GROUPS = 'groups';
}
