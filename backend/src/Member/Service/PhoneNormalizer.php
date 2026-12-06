<?php

declare(strict_types=1);

namespace App\Member\Service;

use App\Shared\Api\ApiProblemException;

final class PhoneNormalizer
{
    public function normalize(?string $raw): ?string
    {
        if (null === $raw || '' === trim($raw)) {
            return null;
        }

        $value = (string) preg_replace('/[\s().\-]/', '', trim($raw));
        if (str_starts_with($value, '00')) {
            $value = '+' . substr($value, 2);
        }

        if (1 !== preg_match('/^\+[1-9]\d{6,14}$/', $value)) {
            throw new ApiProblemException('VALIDATION_ERROR', 400, 'Données invalides', [
                ['field' => 'phone', 'message' => 'Numéro invalide : utilisez le format international (ex. +21650123456).'],
            ]);
        }

        return $value;
    }
}