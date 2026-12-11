<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A kind of consent of the "Catalogo Consensi" (Modulistica > Impostazioni consensi).
 * The system types (with a key) come with the app and cannot be deleted.
 */
class ConsentType extends Model
{
    /** "Promemoria appuntamenti": the automatic reminders go only to who gave it. */
    public const APPOINTMENT_REMINDERS = 'appointment_reminders';

    protected $fillable = [
        'name',
        'description',
        'details',
        'is_active',
        'is_required',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_required' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected $attributes = [
        'is_active' => true,
        'is_required' => false,
        'sort_order' => 0,
    ];

    public function isSystem(): bool
    {
        return filled($this->key);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}
