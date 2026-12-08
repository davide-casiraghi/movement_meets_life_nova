<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * PHAT: the pain (q1-q3, 1A-1C) was 0-10, now the mm of the line from 0 to 10 of the original
 * (0-100, the pain is mm / 10). The answers already saved are multiplied by 10: same score as before.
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
        $columns = array_map(fn (int $n) => 'q'.$n, range(1, 3));

        DB::table('scale_phat')->orderBy('id')->each(function (object $row) use ($columns, $change) {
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
                DB::table('scale_phat')->where('id', $row->id)->update($update);
            }
        });
    }
};
