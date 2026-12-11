<?php

namespace App\Models;

use App\Contracts\ContainsHealthData;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Models\Concerns\LogsDataAccess;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A calendar event. Linked to a patient it reveals that the person is treated,
 * so it is handled as health data (policy, access log, encrypted notes).
 */
class Appointment extends Model implements ContainsHealthData
{
    use HasFactory;
    use LogsDataAccess;
    use SoftDeletes;

    protected $fillable = [
        'type',
        'status',
        'patient_id',
        'service_id',
        'session_package_item_id',
        'user_id',
        'source',
        'title',
        'price',
        'paid',
        'color',
        'starts_at',
        'ends_at',
        'address',
        'notes',
        'recurrence_group',
        'reminder_sent_at',
    ];

    protected $hidden = ['notes'];

    protected function casts(): array
    {
        return [
            'type' => AppointmentType::class,
            'status' => AppointmentStatus::class,
            'price' => 'decimal:2',
            'paid' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'notes' => 'encrypted',
        ];
    }

    protected static function booted(): void
    {
        // Moved: the automatic reminder goes out again for the new time.
        static::saving(function (self $appointment): void {
            if ($appointment->exists && $appointment->isDirty('starts_at') && ! $appointment->isDirty('reminder_sent_at')) {
                $appointment->reminder_sent_at = null;
            }
        });
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function packageItem(): BelongsTo
    {
        return $this->belongsTo(SessionPackageItem::class, 'session_package_item_id');
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Events that overlap the [from, to) interval. */
    /** Labels of type "calendar" (Gestisci etichette), for the filters of the Calendario. */
    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(Label::class);
    }

    public function scopeOverlapping(Builder $query, CarbonInterface $from, CarbonInterface $to): Builder
    {
        return $query->where('starts_at', '<', $to)->where('ends_at', '>', $from);
    }

    /**
     * Sessions to be paid for ("Sedute da saldare"): work appointments with a patient
     * and a price, already started and not cancelled. Paid or not: see `paid`.
     */
    public function scopeToSettle(Builder $query): Builder
    {
        return $query
            ->where('type', AppointmentType::Work->value)
            ->whereNotNull('patient_id')
            ->where('price', '>', 0)
            ->where('status', '!=', AppointmentStatus::Cancelled->value)
            ->where('starts_at', '<=', now());
    }

    /** Events that occupy the professional's time (everything except cancelled ones). */
    public function scopeBlockingTime(Builder $query): Builder
    {
        return $query->where('status', '!=', AppointmentStatus::Cancelled->value);
    }
}
