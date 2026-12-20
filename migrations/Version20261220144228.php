<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * A book's summary, as the book APIs will give it. Schema only.
 */
final class Version20261220144228 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'A book\'s summary';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE book ADD summary LONGTEXT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE book DROP summary');
    }
}
