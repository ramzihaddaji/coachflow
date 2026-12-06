<?php

declare(strict_types=1);

namespace App\Tests\Exercise\Controller;

use App\Tests\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\Cookie;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

final class CategoryControllerTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private function loginAs(KernelBrowser $client, string $email): string
    {
        UserFactory::createOne(['email' => $email, 'plainPassword' => 'CoachFlow1234!']);

        $client->request('GET', '/api/v1/auth/me');
        $cookie = $client->getCookieJar()->get('XSRF-TOKEN');
        self::assertNotNull($cookie);
        $token = $cookie->getValue();

        $client->getCookieJar()->set(new Cookie('XSRF-TOKEN', $token));
        $client->request(
            'POST',
            '/api/v1/auth/login',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_XSRF_TOKEN' => $token],
            json_encode(['email' => $email, 'password' => 'CoachFlow1234!'], \JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(200);

        return $token;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function requestJson(KernelBrowser $client, string $method, string $uri, string $token, array $payload = []): void
    {
        $client->getCookieJar()->set(new Cookie('XSRF-TOKEN', $token));
        $client->request(
            $method,
            $uri,
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_XSRF_TOKEN' => $token],
            json_encode($payload, \JSON_THROW_ON_ERROR),
        );
    }

    public function testRoutesRequireAuthentication(): void
    {
        $client = self::createClient();
        $client->request('GET', '/api/v1/muscles');
        self::assertResponseStatusCodeSame(401);

        $client->request('GET', '/api/v1/exercise-categories');
        self::assertResponseStatusCodeSame(401);
    }

    public function testMusclesListReturnsSeededMuscles(): void
    {
        $client = self::createClient();
        $this->loginAs($client, 'muscles@coachflow.test');

        $client->request('GET', '/api/v1/muscles');
        self::assertResponseStatusCodeSame(200);
        $data = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertGreaterThanOrEqual(30, count($data['data']));
    }

    public function testCategoryCrudDuplicateArchiveRestoreAndIsolation(): void
    {
        $client = self::createClient();
        $token1 = $this->loginAs($client, 'coach1@coachflow.test');

        // Création nominale
        $this->requestJson($client, 'POST', '/api/v1/exercise-categories', $token1, [
            'name' => '  Force  ',
            'description' => 'Exercices lourds',
        ]);
        self::assertResponseStatusCodeSame(201);
        $created = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR)['data'];
        self::assertSame('Force', $created['name']);
        self::assertTrue($created['isActive']);
        $categoryId = $created['id'];

        // Validation 400
        $this->requestJson($client, 'POST', '/api/v1/exercise-categories', $token1, ['name' => '']);
        self::assertResponseStatusCodeSame(400);

        // Doublon insensible à la casse -> 409 CATEGORY_NAME_TAKEN
        $this->requestJson($client, 'POST', '/api/v1/exercise-categories', $token1, ['name' => 'force']);
        self::assertResponseStatusCodeSame(409);
        $dup = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('CATEGORY_NAME_TAKEN', $dup['type']);

        // Renommage
        $this->requestJson($client, 'PATCH', '/api/v1/exercise-categories/' . $categoryId, $token1, [
            'name' => 'Puissance',
        ]);
        self::assertResponseStatusCodeSame(200);
        $updated = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR)['data'];
        self::assertSame('Puissance', $updated['name']);

        // Archive puis restore
        $this->requestJson($client, 'POST', '/api/v1/exercise-categories/' . $categoryId . '/archive', $token1);
        self::assertResponseStatusCodeSame(200);
        self::assertFalse(json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR)['data']['isActive']);

        $this->requestJson($client, 'POST', '/api/v1/exercise-categories/' . $categoryId . '/restore', $token1);
        self::assertResponseStatusCodeSame(200);
        self::assertTrue(json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR)['data']['isActive']);

        // Autre coach -> 404
        $client->getCookieJar()->clear();
        $token2 = $this->loginAs($client, 'coach2@coachflow.test');
        $this->requestJson($client, 'PATCH', '/api/v1/exercise-categories/' . $categoryId, $token2, ['name' => 'Hack']);
        self::assertResponseStatusCodeSame(404);
    }
}
