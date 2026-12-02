<?php

namespace App\Exception;

/**
 * Base class for all business-rule violations. Caught centrally by
 * App\EventSubscriber\ExceptionSubscriber and converted into a structured
 * JSON error response instead of a framework stack trace.
 */
abstract class DomainException extends \RuntimeException
{
    abstract public function errorCode(): string;

    abstract public function httpStatusCode(): int;
}
