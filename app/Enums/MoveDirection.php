<?php

namespace App\Enums;

/**
 * Which way a question moves in the list of an exam.
 */
enum MoveDirection: string
{
    case UP = 'up';
    case DOWN = 'down';
}
