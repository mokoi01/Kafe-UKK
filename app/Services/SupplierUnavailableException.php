<?php

namespace App\Services;

use RuntimeException;
use Throwable;

class SupplierUnavailableException extends RuntimeException
{
    public function __construct(?Throwable $previous = null)
    {
        parent::__construct('Layanan supplier tidak tersedia.', previous: $previous);
    }
}
