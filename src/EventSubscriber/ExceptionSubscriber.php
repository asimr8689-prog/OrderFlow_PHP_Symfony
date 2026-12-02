<?php

namespace App\EventSubscriber;

use App\Exception\DomainException;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Validator\Exception\ValidationFailedException as SymfonyValidationFailedException;

/**
 * Centralized exception handling (spec 3.I): converts every DomainException
 * (and a handful of framework exceptions) into a consistent structured JSON
 * error body instead of a leaking a stack trace, and logs server-side
 * errors (5xx) distinctly from expected client errors (4xx).
 */
final class ExceptionSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly LoggerInterface $logger)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => 'onKernelException'];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        [$status, $errorCode, $message, $details] = match (true) {
            $exception instanceof DomainException => [
                $exception->httpStatusCode(),
                $exception->errorCode(),
                $exception->getMessage(),
                $this->extractDetails($exception),
            ],
            $exception instanceof AccessDeniedException => [403, 'ACCESS_DENIED', 'You do not have permission to perform this action.', []],
            $exception instanceof SymfonyValidationFailedException => [422, 'VALIDATION_FAILED', 'Validation failed.', []],
            $exception instanceof HttpExceptionInterface => [$exception->getStatusCode(), 'HTTP_ERROR', $exception->getMessage(), []],
            default => [500, 'INTERNAL_ERROR', 'An unexpected error occurred.', []],
        };

        if ($status >= 500) {
            $this->logger->error('Unhandled exception', ['exception' => $exception->getMessage(), 'trace_class' => $exception::class]);
        } else {
            $this->logger->info('Handled domain exception', ['error_code' => $errorCode, 'message' => $message]);
        }

        $event->setResponse(new JsonResponse([
            'error' => [
                'code' => $errorCode,
                'message' => $message,
                'details' => $details,
            ],
        ], $status));
    }

    /**
     * @return array<string, mixed>
     */
    private function extractDetails(DomainException $exception): array
    {
        if ($exception instanceof \App\Exception\ValidationFailedException) {
            return $exception->errors;
        }
        if ($exception instanceof \App\Exception\InsufficientStockException) {
            return ['sku' => $exception->sku, 'requested' => $exception->requested, 'available' => $exception->available];
        }

        return [];
    }
}
