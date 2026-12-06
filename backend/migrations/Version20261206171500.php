<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Symfony\Component\Uid\Uuid;

final class Version20261206171500 extends AbstractMigration
{
    private const MUSCLES = [
        'Abdominaux',
        'Adducteurs',
        'Avant-bras',
        'Biceps',
        'Brachial',
        'Carré des lombes',
        'Deltoïde antérieur',
        'Deltoïde latéral',
        'Deltoïde postérieur',
        'Dentelé antérieur',
        'Dorsaux',
        'Fléchisseurs de hanche',
        'Fessiers (grand fessier)',
        'Fessiers (moyen fessier)',
        'Fléchisseurs du poignet',
        'Infra-épineux',
        'Ischio-jambiers',
        'Jumeaux (mollets)',
        'Lombaires',
        'Obliques',
        'Pectoraux (faisceau claviculaire)',
        'Pectoraux (faisceau sternal)',
        'Psoas-iliaque',
        'Quadriceps',
        'Rhomboïdes',
        'Soléaire',
        'Supra-épineux',
        'Trapèzes inférieurs',
        'Trapèzes moyens',
        'Trapèzes supérieurs',
        'Triceps',
    ];

    public function getDescription(): string
    {
        return 'Insère le référentiel initial de 31 muscles courants en français.';
    }

    public function up(Schema $schema): void
    {
        foreach (self::MUSCLES as $name) {
            $this->addSql(
                'INSERT INTO muscles (id, name) VALUES (:id, :name) ON CONFLICT (name) DO NOTHING',
                [
                    'id' => Uuid::v7()->toRfc4122(),
                    'name' => $name,
                ],
            );
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            'DELETE FROM muscles WHERE name IN (' . implode(', ', array_map(static fn (string $n): string => "'" . str_replace("'", "''", $n) . "'", self::MUSCLES)) . ')',
        );
    }
}
