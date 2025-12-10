<?php

namespace App\Exceptions;

use Exception;

class OrderException extends Exception
{
    public static function cannotCancel(): self
    {
        return new self('Order cannot be cancelled');
    }

    public static function notFound(): self
    {
        return new self('Order not found');
    }

    public static function unauthorized(): self
    {
        return new self('You are not authorized to perform this action');
    }
}
