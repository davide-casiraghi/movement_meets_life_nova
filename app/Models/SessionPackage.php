<?php

namespace App\Models;

use App\Contracts\ContainsHealthData;
use App\Models\Concerns\LogsDataAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A package of sessions agreed with a patient ("Pacchetti" of the patient page).
 * It reveals treatments, so it is handled as health data (policy, access log).
 */
class SessionPackage extends Model implements ContainsHealthData
{
    use LogsDataAccess;

    protected $fillable = ['patient_id', 'name'];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(SessionPackageItem::class)->orderBy('position')->orderBy('id');
    }

    public function sessions(): int
    {
        return (int) $this->items->sum('sessions');
    }

    public function total(): float
    {
        return (float) $this->items->sum(fn (SessionPackageItem $item) => $item->total());
    }

    /** Sessions already done (linked appointments that have started). */
    public function used(): int
    {
        return $this->items->sum(fn (SessionPackageItem $item) => $item->used());
    }

    public function scheduled(): int
    {
        return $this->items->sum(fn (SessionPackageItem $item) => $item->scheduled());
    }

    public function toSchedule(): int
    {
        return $this->items->sum(fn (SessionPackageItem $item) => $item->toSchedule());
    }
}
