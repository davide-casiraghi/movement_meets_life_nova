<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Etichette: one list for the whole practice ("Gestisci etichette"), for the patients or for
 * the events of the calendar. The name is encrypted: given to a patient a label can be health
 * data (e.g. a diagnosis), so search and order are done in PHP (the list is short).
 */
class Label extends Model
{
    public const PATIENT = 'patient';

    public const CALENDAR = 'calendar';

    public const TYPES = [self::PATIENT => 'Paziente', self::CALENDAR => 'Calendario'];

    protected $fillable = ['name', 'type', 'is_active'];

    protected $hidden = ['name'];

    protected function casts(): array
    {
        return [
            'name' => 'encrypted',
            'is_active' => 'boolean',
        ];
    }

    public function patients(): BelongsToMany
    {
        return $this->belongsToMany(Patient::class)->withPivot('created_at');
    }

    public function appointments(): BelongsToMany
    {
        return $this->belongsToMany(Appointment::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    /** The name without extra spaces. */
    public static function clean(?string $name): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) $name));
    }

    /** The label of that type with that name (case and spaces ignored), or null. */
    public static function findByName(string $name, string $type, ?int $except = null): ?self
    {
        $key = mb_strtolower(self::clean($name));

        return self::query()->ofType($type)->when($except, fn (Builder $query) => $query->whereKeyNot($except))->get()
            ->first(fn (self $label) => mb_strtolower(self::clean($label->name)) === $key);
    }

    /** The ids of the labels whose name contains $search (case ignored). */
    public static function idsMatching(string $search): array
    {
        $search = mb_strtolower(self::clean($search));

        return self::query()->get()->filter(fn (self $label) => str_contains(mb_strtolower($label->name), $search))->modelKeys();
    }

    /** @return Collection<int, self> the active labels of the patients, by name */
    public static function forPatients(): Collection
    {
        return self::activeOfType(self::PATIENT);
    }

    /** @return Collection<int, self> the active labels of the events of the calendar, by name */
    public static function forCalendar(): Collection
    {
        return self::activeOfType(self::CALENDAR);
    }

    private static function activeOfType(string $type): Collection
    {
        return self::query()->ofType($type)->active()->get()->sortBy(fn (self $label) => mb_strtolower($label->name))->values();
    }
}
