<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261213175118 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'A movement carries an experience base, 1 for those already in the catalogue; an experience gain may point at the finished workout that earned it, and goes with it. Workouts finished before this earn nothing after the fact.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE experience_gain ADD workout_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE experience_gain ADD CONSTRAINT FK_8485E21DA6CCCFC9 FOREIGN KEY (workout_id) REFERENCES workout (id) ON DELETE CASCADE');
        $this->addSql('CREATE INDEX IDX_8485E21DA6CCCFC9 ON experience_gain (workout_id)');
        $this->addSql('ALTER TABLE movement ADD experience_base DOUBLE PRECISION DEFAULT 1 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE experience_gain DROP FOREIGN KEY FK_8485E21DA6CCCFC9');
        $this->addSql('DROP INDEX IDX_8485E21DA6CCCFC9 ON experience_gain');
        $this->addSql('ALTER TABLE experience_gain DROP workout_id');
        $this->addSql('ALTER TABLE movement DROP experience_base');
    }
}
