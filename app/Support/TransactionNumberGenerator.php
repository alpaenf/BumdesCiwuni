<?php

namespace App\Support;

use Illuminate\Database\Eloquent\SoftDeletes;

class TransactionNumberGenerator
{
    /**
     * Generate the next unique sequential transaction code for a given prefix.
     * Includes soft-deleted records so MySQL unique indexes never collide.
     *
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $modelClass
     */
    public static function next(string $modelClass, string $prefix, int $padLength = 3): string
    {
        $usesSoftDeletes = in_array(SoftDeletes::class, class_uses_recursive($modelClass), true);

        $baseQuery = fn () => $usesSoftDeletes ? $modelClass::withTrashed() : $modelClass::query();

        $maxSeq = $baseQuery()
            ->where('nomor_transaksi', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->pluck('nomor_transaksi')
            ->reduce(function (int $carry, string $code) use ($prefix) {
                $suffix = substr($code, strlen($prefix));
                $num = is_numeric($suffix) ? (int) $suffix : 0;
                return max($carry, $num);
            }, 0);

        $nextSeq = $maxSeq + 1;
        do {
            $candidate = $prefix . str_pad((string) $nextSeq, $padLength, '0', STR_PAD_LEFT);
            $nextSeq++;
        } while ($baseQuery()->where('nomor_transaksi', $candidate)->exists());

        return $candidate;
    }
}
