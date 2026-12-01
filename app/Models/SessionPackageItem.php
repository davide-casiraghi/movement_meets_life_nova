<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A treatment of a package: how many sessions and at what price each. */
class SessionPackageItem extends Model
{
    protected $fillable = ['session_package_id', 'service_id', 'service_name', 'sessions', 'unit_price', 'position'];

    protected function casts(): array
    {
        return [
            'sessions' => 'integer',
            'unit_price' => 'decimal:2',
            'position' => 'integer',
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(SessionPackage::class, 'session_package_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** The appointments counted as sessions of this treatment (cancelled ones never count). */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class)
            ->where('status', '!=', AppointmentStatus::Cancelled->value)
            ->orderBy('starts_at');
    }

    public function total(): float
    {
        return $this->sessions * (float) $this->unit_price;
    }

    public function used(): int
    {
        return $this->appointments->filter(fn (Appointment $appointment) => $appointment->starts_at->lte(now()))->count();
    }

    public function scheduled(): int
    {
        return $this->appointments->filter(fn (Appointment $appointment) => $appointment->starts_at->gt(now()))->count();
    }

    public function toSchedule(): int
    {
        return max(0, $this->sessions - $this->used() - $this->scheduled());
    }

    /** Whether an appointment of the patient is this treatment. */
    public function matches(Appointment $appointment): bool
    {
        return $this->service_id
            ? $appointment->service_id === $this->service_id
            : mb_strtolower(trim($appointment->title)) === mb_strtolower(trim($this->service_name));
    }
}
