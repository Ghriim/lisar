<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261210095226 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'A category names the stat what is done in it feeds. Schema only: there is no data to carry over.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE category ADD stat VARCHAR(16) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE category DROP stat');
    }
}
