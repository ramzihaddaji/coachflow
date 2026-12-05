<?php

declare(strict_types=1);

namespace App\Tests\Shared\Api;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;

final class ApiExceptionListenerTest extends KernelTestCase
{
    public function testUnknownApiRouteReturnsProblemDetails(): void
    {
        $kernel = self::bootKernel();

        $response = $kernel->handle(Request::create('/api/v1/does-not-exist'));

        self::assertSame(404, $response->getStatusCode());
        self::assertStringContainsString('application/problem+json', (string) $response->headers->get('Content-Type'));

        $body = json_decode((string) $response->getContent(), true);
        self::assertSame('NOT_FOUND', $body['type']);
        self::assertSame(404, $body['status']);
    }
}