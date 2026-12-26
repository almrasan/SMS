<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class NumberSequence
{
    /**
     * Next number as PREFIX-YYYY-NNNNN. The row lock stops two requests getting the same one.
     */
    public function next(string $prefix): string
    {
        return DB::transaction(function () use ($prefix) {
            $key = $prefix.'-'.now()->year;
            DB::table('number_sequences')->insertOrIgnore(['key' => $key, 'value' => 0]);
            $value = DB::table('number_sequences')->where('key', $key)->lockForUpdate()->value('value') + 1;
            DB::table('number_sequences')->where('key', $key)->update(['value' => $value]);

            return sprintf('%s-%05d', $key, $value);
        });
    }
}
