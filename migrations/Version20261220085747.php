<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * The catalogue's classification: genres — a book's primary one, which it will earn by, and its
 * secondary ones —, series grouping books at their volume number, and publishers' collections
 * grouping editions at their number.
 */
final class Version20261220085747 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Genres, series and publishers\' collections in the book catalogue';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE book_secondary_genre (book_id INT NOT NULL, genre_id INT NOT NULL, INDEX IDX_1B5D74E516A2B381 (book_id), INDEX IDX_1B5D74E54296D31F (genre_id), PRIMARY KEY (book_id, genre_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE genre (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, created_at DATETIME DEFAULT NULL, updated_at DATETIME DEFAULT NULL, UNIQUE INDEX genre_name (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE publisher_collection (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, created_at DATETIME DEFAULT NULL, updated_at DATETIME DEFAULT NULL, publisher_id INT NOT NULL, UNIQUE INDEX publisher_collection_name (publisher_id, name), INDEX IDX_E10280A640C86FCE (publisher_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE series (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, created_at DATETIME DEFAULT NULL, updated_at DATETIME DEFAULT NULL, INDEX series_name (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE book_secondary_genre ADD CONSTRAINT FK_1B5D74E516A2B381 FOREIGN KEY (book_id) REFERENCES book (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE book_secondary_genre ADD CONSTRAINT FK_1B5D74E54296D31F FOREIGN KEY (genre_id) REFERENCES genre (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE publisher_collection ADD CONSTRAINT FK_E10280A640C86FCE FOREIGN KEY (publisher_id) REFERENCES publisher (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE book ADD series_number INT DEFAULT NULL, ADD primary_genre_id INT DEFAULT NULL, ADD series_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE book ADD CONSTRAINT FK_CBE5A33163E9BEEE FOREIGN KEY (primary_genre_id) REFERENCES genre (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE book ADD CONSTRAINT FK_CBE5A3315278319C FOREIGN KEY (series_id) REFERENCES series (id) ON DELETE RESTRICT');
        $this->addSql('CREATE INDEX IDX_CBE5A33163E9BEEE ON book (primary_genre_id)');
        $this->addSql('CREATE INDEX IDX_CBE5A3315278319C ON book (series_id)');
        $this->addSql('ALTER TABLE edition ADD collection_number INT DEFAULT NULL, ADD collection_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE edition ADD CONSTRAINT FK_A891181F514956FD FOREIGN KEY (collection_id) REFERENCES publisher_collection (id) ON DELETE RESTRICT');
        $this->addSql('CREATE INDEX IDX_A891181F514956FD ON edition (collection_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE book_secondary_genre DROP FOREIGN KEY FK_1B5D74E516A2B381');
        $this->addSql('ALTER TABLE book_secondary_genre DROP FOREIGN KEY FK_1B5D74E54296D31F');
        $this->addSql('ALTER TABLE publisher_collection DROP FOREIGN KEY FK_E10280A640C86FCE');
        $this->addSql('DROP TABLE book_secondary_genre');
        $this->addSql('DROP TABLE genre');
        $this->addSql('DROP TABLE publisher_collection');
        $this->addSql('DROP TABLE series');
        $this->addSql('ALTER TABLE book DROP FOREIGN KEY FK_CBE5A33163E9BEEE');
        $this->addSql('ALTER TABLE book DROP FOREIGN KEY FK_CBE5A3315278319C');
        $this->addSql('DROP INDEX IDX_CBE5A33163E9BEEE ON book');
        $this->addSql('DROP INDEX IDX_CBE5A3315278319C ON book');
        $this->addSql('ALTER TABLE book DROP series_number, DROP primary_genre_id, DROP series_id');
        $this->addSql('ALTER TABLE edition DROP FOREIGN KEY FK_A891181F514956FD');
        $this->addSql('DROP INDEX IDX_A891181F514956FD ON edition');
        $this->addSql('ALTER TABLE edition DROP collection_number, DROP collection_id');
    }
}
