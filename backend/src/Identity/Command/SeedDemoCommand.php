<?php

declare(strict_types=1);

namespace App\Identity\Command;

use App\Exercise\Entity\Exercise;
use App\Exercise\Entity\ExerciseCategory;
use App\Exercise\Entity\Muscle;
use App\Exercise\Enum\Difficulty;
use App\Identity\Entity\User;
use App\Member\Entity\MemberProfile;
use Doctrine\ORM\EntityManagerInterface;
use Faker\Factory;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:seed-demo',
    description: 'Génère un jeu de données de démonstration (1 coach, 30 adhérents, 40 exercices). Interdit en prod.',
)]
final class SeedDemoCommand extends Command
{
    public function __construct(
        private readonly KernelInterface $kernel,
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if ('prod' === $this->kernel->getEnvironment()) {
            $io->error('La commande app:seed-demo est interdite en environnement prod.');

            return Command::FAILURE;
        }

        $faker = Factory::create('fr_FR');

        $coach = $this->entityManager->getRepository(User::class)->findOneBy([
            'email' => 'demo@coachflow.local',
        ]);

        if (!$coach instanceof User) {
            $coach = new User('demo@coachflow.local');
            $coach->setPassword($this->passwordHasher->hashPassword($coach, 'CoachFlowDemo123!'));
            $this->entityManager->persist($coach);
        }

        // 30 adhérents
        for ($i = 1; $i <= 30; ++$i) {
            $joinedAt = new \DateTimeImmutable(sprintf('-%d days', random_int(1, 365)));
            $member = new MemberProfile(
                $coach,
                $faker->firstName(),
                $faker->lastName(),
                $joinedAt,
            );
            $member->setPhone(sprintf('+216%08d', 20000000 + $i));
            $member->setNotes($faker->optional(0.4)->sentence());
            if ($i > 25) {
                $member->deactivate();
            }
            $this->entityManager->persist($member);
        }

        // 5 catégories
        $categories = [];
        foreach (['Force', 'Cardio', 'Mobilité', 'Gainage', 'Endurance'] as $catName) {
            $category = new ExerciseCategory($coach, $catName);
            $this->entityManager->persist($category);
            $categories[] = $category;
        }

        /** @var list<Muscle> $muscles */
        $muscles = $this->entityManager->getRepository(Muscle::class)->findAll();
        $difficulties = Difficulty::cases();

        // 40 exercices
        for ($i = 1; $i <= 40; ++$i) {
            $category = $categories[array_rand($categories)];
            $difficulty = $difficulties[array_rand($difficulties)];

            $exercise = new Exercise(
                $coach,
                $category,
                sprintf('Exercice %d - %s', $i, $faker->words(2, true)),
                $difficulty,
            );
            $exercise->setDescription($faker->sentence());
            $exercise->setInstructions($faker->paragraph());
            $exercise->setVideoUrl('https://www.youtube.com/watch?v=dQw4w9WgXcQ');

            if ([] !== $muscles) {
                $primary = $muscles[array_rand($muscles)];
                $exercise->addMuscle($primary, true);
            }

            $this->entityManager->persist($exercise);
        }

        $this->entityManager->flush();

        $io->success('Jeu de démonstration généré : demo@coachflow.local (30 adhérents, 40 exercices).');

        return Command::SUCCESS;
    }
}
