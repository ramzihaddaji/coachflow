<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261205224737 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Tables initiales (users, members, exercises) + pg_trgm, index spéciaux, CHECK et RLS';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE exercise_categories (id UUID NOT NULL, name VARCHAR(100) NOT NULL, description TEXT DEFAULT NULL, is_active BOOLEAN NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, coach_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_7A829A083C105691 ON exercise_categories (coach_id)');
        $this->addSql('CREATE TABLE exercise_muscles (id UUID NOT NULL, is_primary BOOLEAN NOT NULL, exercise_id UUID NOT NULL, muscle_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_exercise_muscle ON exercise_muscles (exercise_id, muscle_id)');
        $this->addSql('CREATE INDEX IDX_F15DD6BEE934951A ON exercise_muscles (exercise_id)');
        $this->addSql('CREATE INDEX IDX_F15DD6BE354FDBB4 ON exercise_muscles (muscle_id)');
        $this->addSql('CREATE TABLE exercises (id UUID NOT NULL, name VARCHAR(150) NOT NULL, difficulty VARCHAR(20) NOT NULL, description TEXT DEFAULT NULL, instructions TEXT DEFAULT NULL, video_url VARCHAR(500) DEFAULT NULL, is_active BOOLEAN NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, coach_id UUID NOT NULL, category_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_exercise_coach_active_cat ON exercises (coach_id, is_active, category_id)');
        $this->addSql('CREATE INDEX IDX_FA149913C105691 ON exercises (coach_id)');
        $this->addSql('CREATE INDEX IDX_FA1499112469DE2 ON exercises (category_id)');
        $this->addSql('CREATE TABLE member_profiles (id UUID NOT NULL, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, phone VARCHAR(20) DEFAULT NULL, birth_date DATE DEFAULT NULL, joined_at DATE NOT NULL, notes TEXT DEFAULT NULL, status VARCHAR(20) NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, coach_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_member_coach_status ON member_profiles (coach_id, status)');
        $this->addSql('CREATE INDEX IDX_7CED26DA3C105691 ON member_profiles (coach_id)');
        $this->addSql('CREATE TABLE muscles (id UUID NOT NULL, name VARCHAR(100) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_2B4821FB5E237E06 ON muscles (name)');
        $this->addSql('CREATE TABLE users (id UUID NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_1483A5E9E7927C74 ON users (email)');
        $this->addSql('ALTER TABLE exercise_categories ADD CONSTRAINT FK_7A829A083C105691 FOREIGN KEY (coach_id) REFERENCES users (id) ON DELETE RESTRICT NOT DEFERRABLE');
        $this->addSql('ALTER TABLE exercise_muscles ADD CONSTRAINT FK_F15DD6BEE934951A FOREIGN KEY (exercise_id) REFERENCES exercises (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE exercise_muscles ADD CONSTRAINT FK_F15DD6BE354FDBB4 FOREIGN KEY (muscle_id) REFERENCES muscles (id) ON DELETE RESTRICT NOT DEFERRABLE');
        $this->addSql('ALTER TABLE exercises ADD CONSTRAINT FK_FA149913C105691 FOREIGN KEY (coach_id) REFERENCES users (id) ON DELETE RESTRICT NOT DEFERRABLE');
        $this->addSql('ALTER TABLE exercises ADD CONSTRAINT FK_FA1499112469DE2 FOREIGN KEY (category_id) REFERENCES exercise_categories (id) ON DELETE RESTRICT NOT DEFERRABLE');
        $this->addSql('ALTER TABLE member_profiles ADD CONSTRAINT FK_7CED26DA3C105691 FOREIGN KEY (coach_id) REFERENCES users (id) ON DELETE RESTRICT NOT DEFERRABLE');

        // --- Ajouts manuels ---

        // Extension de recherche par nom (schéma "extensions" sur Supabase)
        $this->addSql('CREATE SCHEMA IF NOT EXISTS extensions');
        $this->addSql('CREATE EXTENSION IF NOT EXISTS pg_trgm WITH SCHEMA extensions');

        // Index spéciaux
        $this->addSql('CREATE UNIQUE INDEX uniq_category_coach_name ON exercise_categories (coach_id, lower(name))');
        $this->addSql('CREATE UNIQUE INDEX uniq_exercise_primary_muscle ON exercise_muscles (exercise_id) WHERE is_primary');
        $this->addSql('CREATE INDEX idx_member_last_name_trgm ON member_profiles USING gin (last_name extensions.gin_trgm_ops)');
        $this->addSql('CREATE INDEX idx_member_first_name_trgm ON member_profiles USING gin (first_name extensions.gin_trgm_ops)');

        // Contraintes CHECK
        $this->addSql("ALTER TABLE member_profiles ADD CONSTRAINT chk_member_status CHECK (status IN ('ACTIVE','INACTIVE'))");
        $this->addSql("ALTER TABLE exercises ADD CONSTRAINT chk_exercise_difficulty CHECK (difficulty IN ('BEGINNER','INTERMEDIATE','ADVANCED'))");

        // RLS sur chaque table, sans politique (le rôle postgres de Symfony contourne RLS)
        foreach (['users', 'member_profiles', 'exercise_categories', 'exercises', 'muscles', 'exercise_muscles', 'doctrine_migration_versions'] as $table) {
            $this->addSql(sprintf('ALTER TABLE %s ENABLE ROW LEVEL SECURITY', $table));
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE exercise_categories DROP CONSTRAINT FK_7A829A083C105691');
        $this->addSql('ALTER TABLE exercise_muscles DROP CONSTRAINT FK_F15DD6BEE934951A');
        $this->addSql('ALTER TABLE exercise_muscles DROP CONSTRAINT FK_F15DD6BE354FDBB4');
        $this->addSql('ALTER TABLE exercises DROP CONSTRAINT FK_FA149913C105691');
        $this->addSql('ALTER TABLE exercises DROP CONSTRAINT FK_FA1499112469DE2');
        $this->addSql('ALTER TABLE member_profiles DROP CONSTRAINT FK_7CED26DA3C105691');
        $this->addSql('DROP TABLE exercise_categories');
        $this->addSql('DROP TABLE exercise_muscles');
        $this->addSql('DROP TABLE exercises');
        $this->addSql('DROP TABLE member_profiles');
        $this->addSql('DROP TABLE muscles');
        $this->addSql('DROP TABLE users');
        $this->addSql('ALTER TABLE doctrine_migration_versions DISABLE ROW LEVEL SECURITY');
    }
}