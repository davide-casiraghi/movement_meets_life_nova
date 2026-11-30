<?php

namespace App\Models;

use App\Enums\ExpenseCategory;
use App\Enums\ExpenseVatRate;
use Illuminate\Database\Eloquent\Model;

/** Expense of the practice; `amount` is what was paid, VAT included. */
class Expense extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'category' => ExpenseCategory::class,
            'vat_rate' => ExpenseVatRate::class,
            'spent_on' => 'date',
            'amount' => 'decimal:2',
        ];
    }
}
