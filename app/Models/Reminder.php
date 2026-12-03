<?php

namespace App\Models;

use App\Enums\ReminderRepeat;
use App\Models\Concerns\LogsDataAccess;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A personal reminder of a user of the panel (Reminders page): only its owner sees it and gets
 * its notifications. Title and description are encrypted at rest (they may name a patient).
 * The notification is sent at remind_at (UTC) and then again every "repeat" until it is done:
 * next_notification_at is the next one (null: none, e.g. done or sent once).
 */
class Reminder extends Model
{
    use LogsDataAccess;

    /** Notification channels: email is sent; WhatsApp is ready in the form but not sent yet. */
    public const CHANNELS = ['email' => 'Email', 'whatsapp' => 'WhatsApp'];

    protected $guarded = ['id'];

    protected $hidden = ['title', 'description'];

    protected function casts(): array
    {
        return [
            'title' => 'encrypted',
            'description' => 'encrypted',
            'remind_at' => 'datetime',
            'channels' => 'array',
            'repeat' => ReminderRepeat::class,
            'done_at' => 'datetime',
            'next_notification_at' => 'datetime',
            'last_notified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // A new time or "not done" again: the next notification is at the time of the reminder;
        // done: no more notifications.
        static::saving(function (Reminder $reminder): void {
            if ($reminder->done_at !== null) {
                $reminder->next_notification_at = null;
            } elseif (! $reminder->exists || $reminder->isDirty(['remind_at', 'done_at'])) {
                $reminder->next_notification_at = $reminder->remind_at;
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isDone(): bool
    {
        return $this->done_at !== null;
    }

    /** Not done, with a notification due by $now. */
    public function scopeDue(Builder $query, CarbonInterface $now): Builder
    {
        return $query->whereNull('done_at')->whereNotNull('next_notification_at')->where('next_notification_at', '<=', $now);
    }

    /** After a notification: the next one after "repeat", or none. */
    public function markNotified(CarbonInterface $now): void
    {
        $minutes = $this->repeat->minutes();

        $this->forceFill([
            'last_notified_at' => $now,
            'next_notification_at' => $minutes === null ? null : $now->copy()->addMinutes($minutes),
        ])->saveQuietly();
    }
}
