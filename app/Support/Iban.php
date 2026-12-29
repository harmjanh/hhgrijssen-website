<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;

class Iban
{
    /**
     * Only the last four characters, so members can recognise their account
     * without the full number being sent to the browser. Null when there is
     * no IBAN or when the stored value cannot be decrypted.
     */
    public static function masked(Model $model, string $attribute): ?string
    {
        $iban = preg_replace('/\s+/', '', (string) rescue(fn () => $model->getAttribute($attribute)));

        return $iban === '' ? null : '•••• '.substr($iban, -4);
    }
}
