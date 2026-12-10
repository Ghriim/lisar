<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261210095838 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'An experience gain points at what earned it — a done task, a kept habit day — and keeps standing when that goes. Schema only: there is no data to carry over.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE experience_gain ADD task_id INT DEFAULT NULL, ADD habit_entry_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE experience_gain ADD CONSTRAINT FK_8485E21D8DB60186 FOREIGN KEY (task_id) REFERENCES task (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE experience_gain ADD CONSTRAINT FK_8485E21DDFF78C47 FOREIGN KEY (habit_entry_id) REFERENCES habit_entry (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_8485E21D8DB60186 ON experience_gain (task_id)');
        $this->addSql('CREATE INDEX IDX_8485E21DDFF78C47 ON experience_gain (habit_entry_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE experience_gain DROP FOREIGN KEY FK_8485E21D8DB60186');
        $this->addSql('ALTER TABLE experience_gain DROP FOREIGN KEY FK_8485E21DDFF78C47');
        $this->addSql('DROP INDEX IDX_8485E21D8DB60186 ON experience_gain');
        $this->addSql('DROP INDEX IDX_8485E21DDFF78C47 ON experience_gain');
        $this->addSql('ALTER TABLE experience_gain DROP task_id, DROP habit_entry_id');
    }
}
