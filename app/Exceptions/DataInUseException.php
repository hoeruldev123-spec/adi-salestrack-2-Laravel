<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Dilempar saat master data yang akan dihapus masih dipakai data lain
 * (opportunity, transaksi, produk). Dirender sebagai respons 422.
 */
class DataInUseException extends RuntimeException
{
}
