<?php

namespace App\Observers;

use App\Domain\Finance\Models\JournalEntry;
use App\Events\JournalEntryCreated;
use App\Events\JournalEntryDeleted;
use App\Events\JournalEntryUpdated;

class JournalEntryObserver
{
    /**
     * Handle the JournalEntry "created" event.
     */
    public function created(JournalEntry $journalEntry): void
    {
        event(new JournalEntryCreated($journalEntry, 'created', now()->toIso8601String()));
    }

    /**
     * Handle the JournalEntry "updated" event.
     */
    public function updated(JournalEntry $journalEntry): void
    {
        $original = $journalEntry->getOriginal();
        event(new JournalEntryUpdated($journalEntry, $original, 'updated', now()->toIso8601String()));
    }

    /**
     * Handle the JournalEntry "deleted" event.
     */
    public function deleted(JournalEntry $journalEntry): void
    {
        event(new JournalEntryDeleted($journalEntry->id, $journalEntry->reference_id, 'deleted', now()->toIso8601String()));
    }
}
