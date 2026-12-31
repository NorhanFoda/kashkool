<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Subscription contact
    |--------------------------------------------------------------------------
    |
    | The platform's WhatsApp number (local Egyptian format). A center whose trial or subscription ended,
    | or whose account was stopped, is told to contact this number to subscribe.
    |
    */

    'whatsapp' => env('KASHKOOL_WHATSAPP', '01009160863'),

    /*
    |--------------------------------------------------------------------------
    | Data retention for centers that only used the trial
    |--------------------------------------------------------------------------
    |
    | A center that never paid keeps its data this many months after its trial ended; then it is deleted.
    |
    */

    'trial_retention_months' => 3,

    /*
    |--------------------------------------------------------------------------
    | Warning before a center is deleted
    |--------------------------------------------------------------------------
    |
    | The super admin is notified this many days before a center's data is deleted. The super admin can change the
    | number on the "about to be deleted" screen; this is the value used until then.
    |
    */

    'deletion_warning_days' => 3,

];
