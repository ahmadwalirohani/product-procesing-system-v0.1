<?php

namespace App\Listeners;

use App\Events\OnUserAction;
use App\Models\UserLog;

class OnUserActionListener
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(OnUserAction $event): void
    {
        $log = new UserLog();
        $log->user_id = $event->user_id;
        $log->action = $event->action;
        $log->details = $event->details;
        //$log->action_type = $event->actionTypes;
        $log->save();
    }
}