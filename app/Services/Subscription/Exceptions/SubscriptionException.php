<?php
// app/Services/Subscription/Exceptions/SubscriptionException.php

namespace App\Services\Subscription\Exceptions;

use Exception;

class SubscriptionException extends Exception
{
    protected array $context = [];

    public function __construct(string $message, string $code = 'subscription_error', array $context = [], int $statusCode = 403)
    {
        parent::__construct($message, $statusCode);
        $this->context = $context;
    }

    public function getContext(): array
    {
        return $this->context;
    }
}