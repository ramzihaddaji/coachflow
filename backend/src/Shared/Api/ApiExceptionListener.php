<?php

declare(strict_types=1);

namespace App\Shared\Api;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Validator\Exception\ValidationFailedException;

#[AsEventListener(event: KernelEvents::EXCEPTION)]
final class ApiExceptionListener
{
    public function __construct(
        private readonly LoggerInterface $logger,
        #[Autowire('%kernel.debug%')]
        private readonly bool $debug,
    ) {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api')) {
            return;
        }

        $e = $event->getThrowable();
        $violations = [];

        if ($e instanceof ApiProblemException) {
            $status = $e->status;
            $type = $e->type;
            $title = $e->getMessage();
            $violations = $e->violations;
        } elseif ($e instanceof HttpExceptionInterface && $e->getPrevious() instanceof ValidationFailedException) {
            $status = 400;
            $type = 'VALIDATION_ERROR';
            $title = 'Données invalides';
            foreach ($e->getPrevious()->getViolations() as $violation) {
                $violations[] = [
                    'field' => $violation->getPropertyPath(),
                    'message' => (string) $violation->getMessage(),
                ];
            }
        } elseif ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();
            [$type, $title] = match ($status) {
                400 => ['BAD_REQUEST', 'Requête invalide'],
                401 => ['UNAUTHENTICATED', 'Authentification requise'],
                403 => ['FORBIDDEN', 'Action interdite'],
                404 => ['NOT_FOUND', 'Ressource introuvable'],
                405 => ['METHOD_NOT_ALLOWED', 'Méthode non autorisée'],
                429 => ['TOO_MANY_REQUESTS', 'Trop de tentatives'],
                default => ['HTTP_ERROR', 'Erreur'],
            };
        } else {
            $status = 500;
            $type = 'INTERNAL_ERROR';
            $title = 'Erreur interne du serveur';
            $this->logger->error($e->getMessage(), ['exception' => $e]);
        }

        $body = ['type' => $type, 'title' => $title, 'status' => $status];
        if ([] !== $violations) {
            $body['violations'] = $violations;
        }
        if ($this->debug && 500 === $status) {
            $body['detail'] = $e->getMessage();
        }

        $response = new JsonResponse($body, $status);
        $response->headers->set('Content-Type', 'application/problem+json');
        $event->setResponse($response);
    }
}