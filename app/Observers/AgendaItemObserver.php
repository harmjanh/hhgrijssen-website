<?php

namespace App\Observers;

use App\Models\AgendaItem;
use App\Models\Service;
use App\Services\ServiceTitleService;

class AgendaItemObserver
{
    /**
     * Handle the AgendaItem "created" event.
     */
    public function created(AgendaItem $agendaItem): void
    {
    }

    /**
     * Handle the AgendaItem "updating" event.
     *
     * Remember the original start date, because the iCal sync uses it to recognise the item.
     */
    public function updating(AgendaItem $agendaItem): void
    {
        if ($agendaItem->isDirty('start_date')
            && ! $agendaItem->isDirty('feed_start_date')
            && $agendaItem->feed_start_date === null) {
            $agendaItem->feed_start_date = $agendaItem->getOriginal('start_date');
        }
    }

    /**
     * Handle the AgendaItem "updated" event.
     */
    public function updated(AgendaItem $agendaItem): void
    {
    }

    /**
     * Handle the AgendaItem "deleted" event.
     */
    public function deleted(AgendaItem $agendaItem): void
    {
        // Delete the associated service if it exists
        $agendaItem->service?->delete();
    }

    /**
     * Handle the AgendaItem "restored" event.
     */
    public function restored(AgendaItem $agendaItem): void
    {
        //
    }

    /**
     * Handle the AgendaItem "force deleted" event.
     */
    public function forceDeleted(AgendaItem $agendaItem): void
    {
        // Delete the associated service if it exists
        $agendaItem->service?->delete();
    }
}
