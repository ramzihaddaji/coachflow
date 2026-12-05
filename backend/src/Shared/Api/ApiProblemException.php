<?php

declare(strict_types=1);

namespace App\Shared\Api;

class ApiProblemException extends \RuntimeException
{
    /** @param list<array{field: string, message: string}> $violations */
    public function __construct(
        public readonly string $type,
        public readonly int $status,
        string $title,
        public readonly array $violations = [],
    ) {
        parent::__construct($title);
    }

    public static function notFound(string $title = 'Ressource introuvable'): self
    {
        return new self('NOT_FOUND', 404, $title);
    }

    public static function forbidden(string $title = 'Action interdite'): self
    {
        return new self('FORBIDDEN', 403, $title);
    }

    public static function conflict(string $type, string $title): self
    {
        return new self($type, 409, $title);
    }

    public static function unprocessable(string $type, string $title): self
    {
        return new self($type, 422, $title);
    }
}