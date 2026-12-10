<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261210094251 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'A task always has a priority: the column is no longer nullable. Schema only: there is no data to carry over.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE task CHANGE priority priority VARCHAR(16) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE task CHANGE priority priority VARCHAR(16) DEFAULT NULL');
    }
}
