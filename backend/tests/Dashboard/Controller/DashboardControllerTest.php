<?php

declare(strict_types=1);

namespace App\Tests\Dashboard\Controller;

use App\Exercise\Entity\Exercise;
use App\Exercise\Entity\ExerciseCategory;
use App\Exercise\Enum\Difficulty;
use App\Identity\Entity\User;
use App\Member\Entity\MemberProfile;
use App\Tests\Factory\UserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\Cookie;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

final class DashboardControllerTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private function loginAs(KernelBrowser $client, string $email): User
    {
        $user = UserFactory::createOne(['email' => $email, 'plainPassword' => 'CoachFlow1234!']);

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

        return $user;
    }

    public function testDashboardRequiresAuthentication(): void
    {
        $client = self::createClient();
        $client->request('GET', '/api/v1/dashboard');
        self::assertResponseStatusCodeSame(401);
    }

    public function testDashboardCountersMatchDatabaseAndAreIsolatedByCoach(): void
    {
        $client = self::createClient();
        $coach1 = $this->loginAs($client, 'dash1@coachflow.test');
        $coach2 = UserFactory::createOne(['email' => 'dash2@coachflow.test', 'plainPassword' => 'CoachFlow1234!']);

        /** @var EntityManagerInterface $em */
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $coach1 = $em->find(User::class, $coach1->getId());
        $coach2 = $em->find(User::class, $coach2->getId());
        self::assertNotNull($coach1);
        self::assertNotNull($coach2);

        // Données coach 1 : 6 adhérents actifs, 1 inactif, 2 catégories actives (1 archivée), 2 exercices actifs (1 archivé)
        $enrolled = new \DateTimeImmutable('2026-01-01');

        for ($i = 1; $i <= 6; ++$i) {
            $m = new MemberProfile($coach1, 'Prenom' . $i, 'Nom' . $i, $enrolled);
            $m->setPhone('+2161000000' . $i);
            $em->persist($m);
        }
        $inactiveMember = new MemberProfile($coach1, 'Inactif', 'Test', $enrolled);
        $inactiveMember->setPhone('+21610000099');
        $inactiveMember->deactivate();
        $em->persist($inactiveMember);

        $cat1 = new ExerciseCategory($coach1, 'Force');
        $cat2 = new ExerciseCategory($coach1, 'Cardio');
        $catArchived = new ExerciseCategory($coach1, 'Archivée');
        $catArchived->archive();
        $em->persist($cat1);
        $em->persist($cat2);
        $em->persist($catArchived);

        $ex1 = new Exercise($coach1, $cat1, 'Squat', Difficulty::Beginner);
        $ex2 = new Exercise($coach1, $cat2, 'Course', Difficulty::Intermediate);
        $exArchived = new Exercise($coach1, $cat1, 'Vieux', Difficulty::Advanced);
        $exArchived->archive();
        $em->persist($ex1);
        $em->persist($ex2);
        $em->persist($exArchived);

        // Données coach 2 (ne doivent pas influencer coach 1)
        $otherMember = new MemberProfile($coach2, 'Autre', 'Coach', $enrolled);
        $otherMember->setPhone('+21620000001');
        $em->persist($otherMember);
        $catOther = new ExerciseCategory($coach2, 'AutreCat');
        $em->persist($catOther);
        $em->persist(new Exercise($coach2, $catOther, 'AutreEx', Difficulty::Beginner));

        $em->flush();

        $client->request('GET', '/api/v1/dashboard');
        self::assertResponseStatusCodeSame(200);

        $data = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR)['data'];
        self::assertSame(6, $data['counters']['activeMembers']);
        self::assertSame(1, $data['counters']['inactiveMembers']);
        self::assertSame(2, $data['counters']['activeExercises']);
        self::assertSame(2, $data['counters']['activeCategories']);
        self::assertCount(5, $data['recentMembers']);
    }
}
