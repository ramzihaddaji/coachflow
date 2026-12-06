<?php

declare(strict_types=1);

namespace App\Tests\Exercise\Controller;

use App\Tests\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\Cookie;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

final class ExerciseControllerTest extends WebTestCase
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
        $client->request('GET', '/api/v1/exercises');
        self::assertResponseStatusCodeSame(401);
    }

    public function testExerciseCrudValidationFiltersMusclesAndIsolation(): void
    {
        $client = self::createClient();
        $token = $this->loginAs($client, 'ex-coach@coachflow.test');

        // Récupérer 2 muscles
        $client->request('GET', '/api/v1/muscles');
        self::assertResponseStatusCodeSame(200);
        $muscles = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR)['data'];
        $muscle1 = $muscles[0]['id'];
        $muscle2 = $muscles[1]['id'];

        // Créer une catégorie active et une archivée
        $this->requestJson($client, 'POST', '/api/v1/exercise-categories', $token, ['name' => 'Force']);
        self::assertResponseStatusCodeSame(201);
        $catId = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR)['data']['id'];

        $this->requestJson($client, 'POST', '/api/v1/exercise-categories', $token, ['name' => 'Ancienne']);
        self::assertResponseStatusCodeSame(201);
        $archivedCatId = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR)['data']['id'];
        $this->requestJson($client, 'POST', '/api/v1/exercise-categories/' . $archivedCatId . '/archive', $token);
        self::assertResponseStatusCodeSame(200);

        // 422 CATEGORY_ARCHIVED
        $this->requestJson($client, 'POST', '/api/v1/exercises', $token, [
            'name' => 'Squat',
            'categoryId' => $archivedCatId,
            'difficulty' => 'BEGINNER',
        ]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('CATEGORY_ARCHIVED', json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR)['type']);

        // 400 URL vidéo refusée + 2 muscles principaux refusés
        $this->requestJson($client, 'POST', '/api/v1/exercises', $token, [
            'name' => 'Squat',
            'categoryId' => $catId,
            'difficulty' => 'BEGINNER',
            'videoUrl' => 'http://youtube.com/watch?v=123',
        ]);
        self::assertResponseStatusCodeSame(400);

        $this->requestJson($client, 'POST', '/api/v1/exercises', $token, [
            'name' => 'Squat',
            'categoryId' => $catId,
            'difficulty' => 'BEGINNER',
            'muscles' => [
                ['muscleId' => $muscle1, 'isPrimary' => true],
                ['muscleId' => $muscle2, 'isPrimary' => true],
            ],
        ]);
        self::assertResponseStatusCodeSame(400);

        // Création nominale (201)
        $this->requestJson($client, 'POST', '/api/v1/exercises', $token, [
            'name' => 'Squat barre',
            'categoryId' => $catId,
            'difficulty' => 'INTERMEDIATE',
            'videoUrl' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'muscles' => [
                ['muscleId' => $muscle1, 'isPrimary' => true],
            ],
        ]);
        self::assertResponseStatusCodeSame(201);
        $created = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR)['data'];
        $exerciseId = $created['id'];
        self::assertCount(1, $created['muscles']);

        // Remplacement des muscles en bloc via PATCH
        $this->requestJson($client, 'PATCH', '/api/v1/exercises/' . $exerciseId, $token, [
            'name' => 'Squat barre',
            'categoryId' => $catId,
            'difficulty' => 'ADVANCED',
            'muscles' => [
                ['muscleId' => $muscle2, 'isPrimary' => true],
            ],
        ]);
        self::assertResponseStatusCodeSame(200);
        $updated = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR)['data'];
        self::assertSame('ADVANCED', $updated['difficulty']);
        self::assertCount(1, $updated['muscles']);
        self::assertSame($muscle2, $updated['muscles'][0]['muscleId']);

        // Filtres combinés
        $client->request('GET', sprintf('/api/v1/exercises?q=squat&categoryId=%s&difficulty=ADVANCED&muscleId=%s&status=ACTIVE', $catId, $muscle2));
        self::assertResponseStatusCodeSame(200);
        $list = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame(1, $list['meta']['total']);

        // Archive puis restore
        $this->requestJson($client, 'POST', '/api/v1/exercises/' . $exerciseId . '/archive', $token);
        self::assertResponseStatusCodeSame(200);
        self::assertFalse(json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR)['data']['isActive']);

        $this->requestJson($client, 'POST', '/api/v1/exercises/' . $exerciseId . '/restore', $token);
        self::assertResponseStatusCodeSame(200);
        self::assertTrue(json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR)['data']['isActive']);

        // Autre coach -> 404
        $client->getCookieJar()->clear();
        $this->loginAs($client, 'other-ex@coachflow.test');
        $client->request('GET', '/api/v1/exercises/' . $exerciseId);
        self::assertResponseStatusCodeSame(404);
    }
}
