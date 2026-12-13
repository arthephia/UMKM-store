<?php

namespace App\Support;

class Money
{
    /** 89000 -> "Rp 89.000" */
    public static function idr(float|int|string|null $value): string
    {
        return 'Rp '.number_format((float) $value, 0, ',', '.');
    }
}
