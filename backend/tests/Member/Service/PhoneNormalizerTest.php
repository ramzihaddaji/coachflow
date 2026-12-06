<?php

declare(strict_types=1);

namespace App\Tests\Member\Service;

use App\Member\Service\PhoneNormalizer;
use App\Shared\Api\ApiProblemException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PhoneNormalizerTest extends TestCase
{
    #[DataProvider('validNumbers')]
    public function testNormalizesToE164(string $input, string $expected): void
    {
        self::assertSame($expected, (new PhoneNormalizer())->normalize($input));
    }

    /** @return iterable<string, array{string, string}> */
    public static function validNumbers(): iterable
    {
        yield 'espaces' => ['+216 50 123 456', '+21650123456'];
        yield 'préfixe 00' => ['00216 50.123.456', '+21650123456'];
        yield 'parenthèses et tirets' => ['+33 (6) 12-34-56-78', '+33612345678'];
    }

    public function testEmptyBecomesNull(): void
    {
        self::assertNull((new PhoneNormalizer())->normalize('  '));
        self::assertNull((new PhoneNormalizer())->normalize(null));
    }

    public function testLocalNumberIsRejected(): void
    {
        $this->expectException(ApiProblemException::class);
        (new PhoneNormalizer())->normalize('50 123 456');
    }
}