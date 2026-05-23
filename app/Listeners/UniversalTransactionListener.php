<?php

namespace App\Listeners;

use App\Actions\FinancialActions;
use App\Events\UniversalTransactionEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class UniversalTransactionListener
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
    public function handle(UniversalTransactionEvent $event): void
    {
        FinancialActions::StoreFinanceSummary($event->statement);
    }
}
