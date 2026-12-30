<?php

namespace App\Models;

use App\Enums\VatCode;
use App\Support\Site;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A service of the price list (listino prezzi). "price" is the taxable amount (imponibile).
 */
class Service extends Model
{
    use HasFactory;

    /** Preset colours offered in the form ("Colore 1" ... "Colore 12"). */
    public const COLORS = [
        '#A8B8F8',
        '#8FE3C0',
        '#D4B0F8',
        '#F08C7C',
        '#F5D76E',
        '#F4B87E',
        '#76D3D8',
        '#E0E0E0',
        '#5B82E6',
        '#6AB04C',
        '#C8372D',
        '#9B6B4E',
    ];

    /** Names of the colours, for the filters of the Calendario. */
    public const COLOR_NAMES = [
        '#A8B8F8' => 'Blu lavanda',
        '#8FE3C0' => 'Verde acqua',
        '#D4B0F8' => 'Lilla',
        '#F08C7C' => 'Corallo',
        '#F5D76E' => 'Giallo',
        '#F4B87E' => 'Pesca',
        '#76D3D8' => 'Turchese',
        '#E0E0E0' => 'Grigio',
        '#5B82E6' => 'Blu',
        '#6AB04C' => 'Verde',
        '#C8372D' => 'Rosso',
        '#9B6B4E' => 'Marrone',
    ];

    protected $fillable = [
        'name',
        'code',
        'color',
        'description',
        'duration_minutes',
        'vat_code',
        'price',
        'booking_visible',
        'booking_site',
        'archived_at',
    ];

    /** Visible in the online booking by default (also when created without the column, e.g. in code). */
    protected $attributes = [
        'booking_visible' => true,
        'booking_site' => Site::BOTH,
    ];

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'vat_code' => VatCode::class,
            'price' => 'decimal:2',
            'booking_visible' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->whereNotNull('archived_at');
    }

    /** Offered in "Prenota un trattamento" (Listino prezzi › Visibilità). */
    public function scopeVisibleInBooking(Builder $query): Builder
    {
        return $query->where('booking_visible', true);
    }

    /** Offered in the online booking of a website (Listino prezzi › Sito di prenotazione). */
    public function scopeForBookingSite(Builder $query, string $site): Builder
    {
        return $query->whereIn('booking_site', [$site, Site::BOTH]);
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function archive(): void
    {
        $this->update(['archived_at' => now()]);
    }

    public function unarchive(): void
    {
        $this->update(['archived_at' => null]);
    }
}
