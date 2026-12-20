<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * The shelves: a person's own, and the books of their library on them. Schema only.
 */
final class Version20261220114628 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Shelves of a person\'s own, and the library books on them';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE shelf (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(50) NOT NULL, created_at DATETIME DEFAULT NULL, updated_at DATETIME DEFAULT NULL, owner_id INT NOT NULL, UNIQUE INDEX shelf_owner_name (owner_id, name), INDEX IDX_A5475BE37E3C61F9 (owner_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE user_book_shelf (user_book_id INT NOT NULL, shelf_id INT NOT NULL, INDEX IDX_CE288764EAFAD8B (user_book_id), INDEX IDX_CE288767C12FBC0 (shelf_id), PRIMARY KEY (user_book_id, shelf_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE shelf ADD CONSTRAINT FK_A5475BE37E3C61F9 FOREIGN KEY (owner_id) REFERENCES user_account (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user_book_shelf ADD CONSTRAINT FK_CE288764EAFAD8B FOREIGN KEY (user_book_id) REFERENCES user_book (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user_book_shelf ADD CONSTRAINT FK_CE288767C12FBC0 FOREIGN KEY (shelf_id) REFERENCES shelf (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE shelf DROP FOREIGN KEY FK_A5475BE37E3C61F9');
        $this->addSql('ALTER TABLE user_book_shelf DROP FOREIGN KEY FK_CE288764EAFAD8B');
        $this->addSql('ALTER TABLE user_book_shelf DROP FOREIGN KEY FK_CE288767C12FBC0');
        $this->addSql('DROP TABLE shelf');
        $this->addSql('DROP TABLE user_book_shelf');
    }
}
