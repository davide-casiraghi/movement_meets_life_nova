<?php

namespace App\Models;

use App\Contracts\ContainsHealthData;
use App\Models\Concerns\LogsDataAccess;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * An attachment of a patient ("Allegati" of the patient page): PNG, JPG or PDF up to MAX_KB.
 * Health data: the file is encrypted with the APP_KEY on the private disk (FOLDER, never public,
 * in the nightly backup) under a random name; the original name is encrypted in the database.
 */
class PatientAttachment extends Model implements ContainsHealthData
{
    use LogsDataAccess;

    public const DISK = 'local';

    public const FOLDER = 'patient-attachments';

    public const MAX_KB = 5120;

    public const MIMES = ['png', 'jpg', 'jpeg', 'pdf'];

    protected $fillable = ['patient_id', 'original_name', 'mime_type', 'size', 'path', 'created_by'];

    protected $hidden = ['original_name'];

    protected function casts(): array
    {
        return ['original_name' => 'encrypted', 'size' => 'integer'];
    }

    protected static function booted(): void
    {
        // The file goes with its row.
        static::deleted(fn (self $attachment) => self::disk()->delete($attachment->path));
    }

    public static function disk(): Filesystem
    {
        return Storage::disk(self::DISK);
    }

    /** Encrypts and stores the uploaded file, then the row. */
    public static function store(Patient $patient, UploadedFile $file): self
    {
        $path = self::FOLDER.'/'.Str::random(40);
        self::disk()->put($path, Crypt::encrypt($file->get()));

        return self::create([
            'patient_id' => $patient->getKey(),
            'original_name' => Str::limit($file->getClientOriginalName(), 200, ''),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'size' => $file->getSize(),
            'path' => $path,
            'created_by' => auth()->id(),
        ]);
    }

    /** The file, decrypted. */
    public function contents(): string
    {
        return Crypt::decrypt(self::disk()->get($this->path));
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
