<?php

namespace App\Models;

use App\Enums\TsExpenseType;
use App\Enums\VatCode;
use App\Models\Concerns\LogsDataAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sistema TS credentials and sending defaults of a physiotherapist.
 * Credentials are encrypted at rest and hidden from serialization; changes go
 * to the access log (field names only).
 */
class TsSetting extends Model
{
    use LogsDataAccess;

    protected $guarded = ['id'];

    protected $hidden = ['username', 'password', 'pincode'];

    protected function casts(): array
    {
        return [
            'username' => 'encrypted',
            'password' => 'encrypted',
            'pincode' => 'encrypted',
            'expense_type' => TsExpenseType::class,
            'stamp_vat_nature' => VatCode::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
