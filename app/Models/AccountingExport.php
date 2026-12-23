<?php

namespace App\Models;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

/**
 * A request of "Esporta documenti contabili" (Contabilità): which documents, which period, which
 * format, and the file made for it (a ZIP or a CSV), encrypted on the private disk. Requests and
 * files are removed after DAYS days (model:prune).
 */
class AccountingExport extends Model
{
    use Prunable;

    public const DISK = 'private';

    public const FOLDER = 'accounting-exports';

    public const DAYS = 7;

    /** documents => [label, description, formats] */
    public const DOCUMENTS = [
        'active' => ['Fatture attive', 'Emesse ai tuoi pazienti', ['pdf', 'csv']],
        'passive' => ['Fatture passive', 'Ricevute dai fornitori', ['pdf', 'xml']],
    ];

    /** format => [label, description, extension] */
    public const FORMATS = [
        'pdf' => ['PDF', 'Una copia leggibile di ogni fattura, da archiviare o stampare', '.pdf'],
        'csv' => ['CSV', 'Un riepilogo in tabella, da aprire con Excel o Numbers', '.csv'],
        'xml' => ['XML', 'I file XML in formato FatturaPA, da girare al commercialista', '.xml'],
    ];

    protected $fillable = ['user_id', 'documents', 'format', 'starts_on', 'ends_on', 'status', 'document_count', 'file_path', 'file_name', 'file_size'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'document_count' => 'integer',
            'file_size' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(fn (self $export) => $export->file_path ? self::disk()->delete($export->file_path) : null);
    }

    public static function disk(): Filesystem
    {
        return Storage::disk(self::DISK);
    }

    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays(self::DAYS));
    }

    /** The file is deleted with the row (the "deleted" event also runs when pruning). */
    protected function pruning(): void {}

    /** The file, decrypted. */
    public function contents(): string
    {
        return Crypt::decrypt(self::disk()->get($this->file_path));
    }

    public function isReady(): bool
    {
        return $this->status === 'ready' && $this->file_path && self::disk()->exists($this->file_path);
    }

    public function expiresAt(): \Illuminate\Support\Carbon
    {
        return $this->created_at->copy()->addDays(self::DAYS);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
