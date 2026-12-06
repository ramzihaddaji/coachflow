<?php

declare(strict_types=1);

namespace App\Exercise\Validator;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

final class VideoUrlValidator extends ConstraintValidator
{
    private const ALLOWED_HOSTS = [
        'youtube.com',
        'www.youtube.com',
        'm.youtube.com',
        'youtu.be',
        'www.youtu.be',
        'vimeo.com',
        'www.vimeo.com',
    ];

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof VideoUrl) {
            throw new UnexpectedTypeException($constraint, VideoUrl::class);
        }

        if (null === $value || '' === $value) {
            return;
        }

        if (!is_string($value)) {
            $this->context->buildViolation($constraint->message)->addViolation();

            return;
        }

        $parts = parse_url(trim($value));
        if (false === $parts || !isset($parts['scheme'], $parts['host'])) {
            $this->context->buildViolation($constraint->message)->addViolation();

            return;
        }

        $scheme = mb_strtolower($parts['scheme']);
        $host = mb_strtolower($parts['host']);

        if ('https' !== $scheme || !in_array($host, self::ALLOWED_HOSTS, true)) {
            $this->context->buildViolation($constraint->message)->addViolation();
        }
    }
}
