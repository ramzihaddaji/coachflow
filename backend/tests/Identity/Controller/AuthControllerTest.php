<?php

declare(strict_types=1);

namespace App\Tests\Identity\Controller;

use App\Tests\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\Cookie;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

final class AuthControllerTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private function obtainXsrfToken(KernelBrowser $client): string
    {
        $client->request('GET', '/api/v1/auth/me');
        $cookie = $client->getCookieJar()->get('XSRF-TOKEN');
        self::assertNotNull($cookie, 'Le cookie XSRF-TOKEN doit être déposé sur /api/*');

        return $cookie->getValue();
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function postJsonWithCsrf(KernelBrowser $client, string $uri, array $payload = [], ?string $xsrfToken = null): void
    {
        $token = $xsrfToken ?? $this->obtainXsrfToken($client);
        $client->getCookieJar()->set(new Cookie('XSRF-TOKEN', $token));

        $client->request(
            'POST',
            $uri,
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_XSRF_TOKEN' => $token,
            ],
            json_encode($payload, \JSON_THROW_ON_ERROR),
        );
    }

    public function testHealthIsPublic(): void
    {
        $client = self::createClient();
        $client->request('GET', '/api/v1/health');

        self::assertResponseStatusCodeSame(200);
    }

    public function testMeWithoutSessionReturns401(): void
    {
        $client = self::createClient();
        $client->request('GET', '/api/v1/auth/me');

        self::assertResponseStatusCodeSame(401);
        $data = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('UNAUTHENTICATED', $data['type']);
    }

    public function testLoginWithoutCsrfReturns403(): void
    {
        $client = self::createClient();
        $client->request(
            'POST',
            '/api/v1/auth/login',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['email' => 'coach@example.com', 'password' => 'CoachFlow1234!'], \JSON_THROW_ON_ERROR),
        );

        self::assertResponseStatusCodeSame(403);
        $data = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('FORBIDDEN', $data['type']);
    }

    public function testLoginWithoutJsonContentTypeReturns415(): void
    {
        $client = self::createClient();
        $token = $this->obtainXsrfToken($client);

        $client->request(
            'POST',
            '/api/v1/auth/login',
            [],
            [],
            [
                'CONTENT_TYPE' => 'text/plain',
                'HTTP_X_XSRF_TOKEN' => $token,
            ],
            '{}',
        );

        self::assertResponseStatusCodeSame(415);
    }

    public function testLoginSuccessMeAndLogout(): void
    {
        $client = self::createClient();
        UserFactory::createOne([
            'email' => 'coach@coachflow.test',
            'plainPassword' => 'CoachFlow1234!',
        ]);

        $this->postJsonWithCsrf($client, '/api/v1/auth/login', [
            'email' => 'coach@coachflow.test',
            'password' => 'CoachFlow1234!',
        ]);

        self::assertResponseStatusCodeSame(200);
        $loginData = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('coach@coachflow.test', $loginData['data']['email']);
        self::assertContains('ROLE_COACH', $loginData['data']['roles']);

        $client->request('GET', '/api/v1/auth/me');
        self::assertResponseStatusCodeSame(200);
        $meData = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('coach@coachflow.test', $meData['data']['email']);

        $this->postJsonWithCsrf($client, '/api/v1/auth/logout');
        self::assertResponseStatusCodeSame(204);

        $client->request('GET', '/api/v1/auth/me');
        self::assertResponseStatusCodeSame(401);
    }

    public function testLoginWithWrongPasswordReturns401And6thAttemptReturns429(): void
    {
        $client = self::createClient();
        $email = sprintf('throttle-%s@coachflow.test', bin2hex(random_bytes(4)));
        UserFactory::createOne([
            'email' => $email,
            'plainPassword' => 'CoachFlow1234!',
        ]);

        $token = $this->obtainXsrfToken($client);

        for ($i = 1; $i <= 5; ++$i) {
            $this->postJsonWithCsrf($client, '/api/v1/auth/login', [
                'email' => $email,
                'password' => 'WrongPassword123!',
            ], $token);

            self::assertResponseStatusCodeSame(401);
            $data = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
            self::assertSame('UNAUTHENTICATED', $data['type']);
        }

        $this->postJsonWithCsrf($client, '/api/v1/auth/login', [
            'email' => $email,
            'password' => 'WrongPassword123!',
        ], $token);

        self::assertResponseStatusCodeSame(429);
        $data = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('TOO_MANY_REQUESTS', $data['type']);
    }
}
