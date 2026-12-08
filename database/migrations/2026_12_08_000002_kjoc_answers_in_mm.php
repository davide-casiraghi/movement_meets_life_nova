<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * KJOC: the answers of the lines (q1-q10) were 0-10, now the mm of the 10 cm line of the original
 * (0-100, the score is mm / 10). The answers already saved are multiplied by 10: same score as before.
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
        $columns = array_map(fn (int $n) => 'q'.$n, range(1, 10));

        DB::table('scale_kjoc')->orderBy('id')->each(function (object $row) use ($columns, $change) {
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
                DB::table('scale_kjoc')->where('id', $row->id)->update($update);
            }
        });
    }
};
