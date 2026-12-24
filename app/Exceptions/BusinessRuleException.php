<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Permintaan ditolak karena aturan bisnis (mis. mempublikasikan simulasi yang
 * belum selesai). Dirender sebagai respons 422.
 */
class BusinessRuleException extends RuntimeException
{
}
