<?php

namespace App\Services;

use RuntimeException;
use Throwable;

class SupplierUnavailableException extends RuntimeException
{
    public function __construct(string $message = 'Layanan supplier tidak tersedia.', ?Throwable $previous = null)
    {
        parent::__construct($message, previous: $previous);
    }
}
