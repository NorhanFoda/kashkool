<?php

namespace App\Http\Requests\Groups;

use App\Models\ClassSession;

/**
 * The makeup date and time of a postponed session: same fields as a one-off session, but the postponed
 * session itself does not count as an overlap.
 */
class PostponeSessionRequest extends ExtraSessionRequest
{
    protected function postponedSession(): ?ClassSession
    {
        /** @var ClassSession $session */
        $session = $this->route('classSession');

        return $session;
    }
}
