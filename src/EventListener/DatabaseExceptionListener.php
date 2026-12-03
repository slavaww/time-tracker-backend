<?php

declare(strict_types=1);

namespace App\EventListener;

use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;

#[AsEventListener(event: ExceptionEvent::class)]
final class DatabaseExceptionListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        $throwable = $event->getThrowable();
        if ($this->contains($throwable, UniqueConstraintViolationException::class)) {
            $event->setResponse(new JsonResponse(['message' => 'Already exists.'], JsonResponse::HTTP_UNPROCESSABLE_ENTITY));

            return;
        }
        if ($this->contains($throwable, ForeignKeyConstraintViolationException::class)) {
            $event->setResponse(new JsonResponse(['message' => 'Record is still in use.'], JsonResponse::HTTP_CONFLICT));
        }
    }

    /** @param class-string $class */
    private function contains(\Throwable $throwable, string $class): bool
    {
        while ($throwable !== null) {
            if ($throwable instanceof $class) {
                return true;
            }
            $throwable = $throwable->getPrevious();
        }

        return false;
    }
}
