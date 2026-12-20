<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * A library book no longer owns an edition: each reading carries its own, as it already did. Schema
 * only.
 */
final class Version20261220144842 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'The edition is the reading\'s own, no longer the library book\'s';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE user_book DROP FOREIGN KEY `FK_B164EFF874281A5E`');
        $this->addSql('DROP INDEX IDX_B164EFF874281A5E ON user_book');
        $this->addSql('ALTER TABLE user_book DROP edition_id');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE user_book ADD edition_id INT NOT NULL');
        $this->addSql('ALTER TABLE user_book ADD CONSTRAINT `FK_B164EFF874281A5E` FOREIGN KEY (edition_id) REFERENCES edition (id)');
        $this->addSql('CREATE INDEX IDX_B164EFF874281A5E ON user_book (edition_id)');
    }
}
