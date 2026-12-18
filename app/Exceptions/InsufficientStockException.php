<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    public function __construct(public readonly int $availableStock)
    {
        parent::__construct('Stok tidak mencukupi.');
    }
}
