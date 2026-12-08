<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * RC-QOL: the answers were 0-10 (10 points each), now 0-100 as the line of the original
 * (one point each). The answers already saved are multiplied by 10: same points as before.
 * The columns are encrypted (cast "encrypted"): decrypted, changed and encrypted again.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->convert(fn (int $value) => $value <= 10 ? $value * 10 : $value);
    }

    public function down(): void
    {
        $this->convert(fn (int $value) => (int) round($value / 10));
    }

    private function convert(Closure $change): void
    {
        $columns = array_map(fn (int $n) => 'q'.$n, range(1, 34));

        DB::table('scale_rcqol')->orderBy('id')->each(function (object $row) use ($columns, $change) {
            $update = [];
            foreach ($columns as $column) {
                if ($row->{$column} === null) {
                    continue;
                }
                $value = Crypt::decryptString($row->{$column});
                if (ctype_digit($value)) {
                    $update[$column] = Crypt::encryptString((string) $change((int) $value));
                }
            }
            if ($update !== []) {
                DB::table('scale_rcqol')->where('id', $row->id)->update($update);
            }
        });
    }
};
