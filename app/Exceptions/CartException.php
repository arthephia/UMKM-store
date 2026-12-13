<?php

namespace App\Exceptions;

use RuntimeException;

/** Kesalahan bisnis keranjang (stok kurang, produk tidak tersedia). Pesan aman ditampilkan ke pengguna. */
class CartException extends RuntimeException
{
}
