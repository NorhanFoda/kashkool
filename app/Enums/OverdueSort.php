<?php

namespace App\Enums;

enum OverdueSort: string
{
    case AMOUNT = 'amount';
    case DAYS = 'days';
}
