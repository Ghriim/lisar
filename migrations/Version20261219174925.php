<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * The library remodelled: authors, publishers and editions of their own, a book's authors in order,
 * and the book in a person's library — the edition owned, a rating, a review — which the readings
 * now hang from. Nothing is in production: the readings already there are deleted, not carried
 * over, and the catalogue is the fixtures' to fill again.
 */
final class Version20261219174925 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'The library: authors, publishers, editions; a person\'s books, which readings hang from';
    }

    public function up(Schema $schema): void
    {
        // A reading now hangs from a library book: those there hang from nothing, and go.
        $this->addSql('DELETE FROM reading');
        $this->addSql('CREATE TABLE author (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, created_at DATETIME DEFAULT NULL, updated_at DATETIME DEFAULT NULL, INDEX author_name (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE book_author (id INT AUTO_INCREMENT NOT NULL, position INT NOT NULL, created_at DATETIME DEFAULT NULL, updated_at DATETIME DEFAULT NULL, book_id INT NOT NULL, author_id INT NOT NULL, UNIQUE INDEX book_author_unique (book_id, author_id), INDEX IDX_9478D34516A2B381 (book_id), INDEX IDX_9478D345F675F31B (author_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE edition (id INT AUTO_INCREMENT NOT NULL, isbn VARCHAR(13) DEFAULT NULL, page_count INT NOT NULL, cover_url VARCHAR(512) DEFAULT NULL, created_at DATETIME DEFAULT NULL, updated_at DATETIME DEFAULT NULL, book_id INT NOT NULL, publisher_id INT DEFAULT NULL, UNIQUE INDEX edition_isbn (isbn), INDEX IDX_A891181F16A2B381 (book_id), INDEX IDX_A891181F40C86FCE (publisher_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE publisher (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, created_at DATETIME DEFAULT NULL, updated_at DATETIME DEFAULT NULL, INDEX publisher_name (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE user_book (id INT AUTO_INCREMENT NOT NULL, rating SMALLINT DEFAULT NULL, review LONGTEXT DEFAULT NULL, created_at DATETIME DEFAULT NULL, updated_at DATETIME DEFAULT NULL, owner_id INT NOT NULL, book_id INT NOT NULL, edition_id INT NOT NULL, UNIQUE INDEX user_book_owner_book (owner_id, book_id), INDEX IDX_B164EFF87E3C61F9 (owner_id), INDEX IDX_B164EFF816A2B381 (book_id), INDEX IDX_B164EFF874281A5E (edition_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE book_author ADD CONSTRAINT FK_9478D34516A2B381 FOREIGN KEY (book_id) REFERENCES book (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE book_author ADD CONSTRAINT FK_9478D345F675F31B FOREIGN KEY (author_id) REFERENCES author (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE edition ADD CONSTRAINT FK_A891181F16A2B381 FOREIGN KEY (book_id) REFERENCES book (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE edition ADD CONSTRAINT FK_A891181F40C86FCE FOREIGN KEY (publisher_id) REFERENCES publisher (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE user_book ADD CONSTRAINT FK_B164EFF87E3C61F9 FOREIGN KEY (owner_id) REFERENCES user_account (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user_book ADD CONSTRAINT FK_B164EFF816A2B381 FOREIGN KEY (book_id) REFERENCES book (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE user_book ADD CONSTRAINT FK_B164EFF874281A5E FOREIGN KEY (edition_id) REFERENCES edition (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE book DROP author, DROP page_count, DROP cover_url');
        $this->addSql('ALTER TABLE reading DROP FOREIGN KEY `FK_C11AFC4116A2B381`');
        $this->addSql('ALTER TABLE reading DROP FOREIGN KEY `FK_C11AFC417E3C61F9`');
        $this->addSql('DROP INDEX IDX_C11AFC4116A2B381 ON reading');
        $this->addSql('DROP INDEX IDX_C11AFC417E3C61F9 ON reading');
        $this->addSql('DROP INDEX reading_owner_status ON reading');
        $this->addSql('ALTER TABLE reading ADD user_book_id INT NOT NULL, DROP owner_id, DROP book_id');
        $this->addSql('ALTER TABLE reading ADD CONSTRAINT FK_C11AFC414EAFAD8B FOREIGN KEY (user_book_id) REFERENCES user_book (id) ON DELETE CASCADE');
        $this->addSql('CREATE INDEX reading_status ON reading (status)');
        $this->addSql('CREATE INDEX IDX_C11AFC414EAFAD8B ON reading (user_book_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DELETE FROM reading');
        $this->addSql('ALTER TABLE reading DROP FOREIGN KEY FK_C11AFC414EAFAD8B');
        $this->addSql('DROP INDEX reading_status ON reading');
        $this->addSql('DROP INDEX IDX_C11AFC414EAFAD8B ON reading');
        $this->addSql('ALTER TABLE reading DROP user_book_id, ADD owner_id INT NOT NULL, ADD book_id INT NOT NULL');
        $this->addSql('ALTER TABLE reading ADD CONSTRAINT FK_C11AFC417E3C61F9 FOREIGN KEY (owner_id) REFERENCES user_account (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE reading ADD CONSTRAINT FK_C11AFC4116A2B381 FOREIGN KEY (book_id) REFERENCES book (id) ON DELETE RESTRICT');
        $this->addSql('CREATE INDEX IDX_C11AFC4116A2B381 ON reading (book_id)');
        $this->addSql('CREATE INDEX IDX_C11AFC417E3C61F9 ON reading (owner_id)');
        $this->addSql('CREATE INDEX reading_owner_status ON reading (owner_id, status)');
        $this->addSql('DROP TABLE user_book');
        $this->addSql('DROP TABLE book_author');
        $this->addSql('DROP TABLE edition');
        $this->addSql('DROP TABLE author');
        $this->addSql('DROP TABLE publisher');
        // The book's edition fields come back empty: the catalogue is the fixtures' to fill again.
        $this->addSql('DELETE FROM book');
        $this->addSql('ALTER TABLE book ADD author VARCHAR(255) NOT NULL, ADD page_count INT NOT NULL, ADD cover_url VARCHAR(512) DEFAULT NULL');
    }
}
