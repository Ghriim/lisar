<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261219171414 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'The library: a common book catalogue, and each person\'s readings of its books; an experience gain may point at the ended reading that earned it, and goes with it.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE book (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) NOT NULL, author VARCHAR(255) NOT NULL, page_count INT NOT NULL, cover_url VARCHAR(512) DEFAULT NULL, created_at DATETIME DEFAULT NULL, updated_at DATETIME DEFAULT NULL, INDEX book_title (title), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE reading (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(16) NOT NULL, current_page INT DEFAULT NULL, stopped_at_page INT DEFAULT NULL, started_at DATETIME DEFAULT NULL, ended_at DATETIME DEFAULT NULL, created_at DATETIME DEFAULT NULL, updated_at DATETIME DEFAULT NULL, owner_id INT NOT NULL, book_id INT NOT NULL, INDEX reading_owner_status (owner_id, status), INDEX IDX_C11AFC417E3C61F9 (owner_id), INDEX IDX_C11AFC4116A2B381 (book_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE reading ADD CONSTRAINT FK_C11AFC417E3C61F9 FOREIGN KEY (owner_id) REFERENCES user_account (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE reading ADD CONSTRAINT FK_C11AFC4116A2B381 FOREIGN KEY (book_id) REFERENCES book (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE experience_gain ADD reading_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE experience_gain ADD CONSTRAINT FK_8485E21D527275CD FOREIGN KEY (reading_id) REFERENCES reading (id) ON DELETE CASCADE');
        $this->addSql('CREATE INDEX IDX_8485E21D527275CD ON experience_gain (reading_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE experience_gain DROP FOREIGN KEY FK_8485E21D527275CD');
        $this->addSql('DROP INDEX IDX_8485E21D527275CD ON experience_gain');
        $this->addSql('ALTER TABLE experience_gain DROP reading_id');
        $this->addSql('ALTER TABLE reading DROP FOREIGN KEY FK_C11AFC417E3C61F9');
        $this->addSql('ALTER TABLE reading DROP FOREIGN KEY FK_C11AFC4116A2B381');
        $this->addSql('DROP TABLE book');
        $this->addSql('DROP TABLE reading');
    }
}
