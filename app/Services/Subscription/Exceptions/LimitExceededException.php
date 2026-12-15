<?php

namespace App\Services\Subscription\Exceptions;

class LimitExceededException extends SubscriptionException
{
    public function __construct(string $message, string $code = 'limit_exceeded', array $context = [])
    {
        parent::__construct($message, $code, $context, 403);
    }
}
