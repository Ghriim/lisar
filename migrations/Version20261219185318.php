<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Audio books: an edition gets a format — print, in pages; audio, in minutes, with an ASIN and its
 * narrators in order —, and a reading the edition it is read in, its position and stopping point
 * now in that edition's unit. The readings there keep what they had: their position is renamed,
 * and their edition is the one their library book owns.
 */
final class Version20261219185318 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Audio editions: format, duration, ASIN, narrators; a reading\'s edition and position';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE edition_narrator (id INT AUTO_INCREMENT NOT NULL, position INT NOT NULL, created_at DATETIME DEFAULT NULL, updated_at DATETIME DEFAULT NULL, edition_id INT NOT NULL, narrator_id INT NOT NULL, UNIQUE INDEX edition_narrator_unique (edition_id, narrator_id), INDEX IDX_8A610E1374281A5E (edition_id), INDEX IDX_8A610E139906820D (narrator_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE narrator (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, created_at DATETIME DEFAULT NULL, updated_at DATETIME DEFAULT NULL, INDEX narrator_name (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE edition_narrator ADD CONSTRAINT FK_8A610E1374281A5E FOREIGN KEY (edition_id) REFERENCES edition (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE edition_narrator ADD CONSTRAINT FK_8A610E139906820D FOREIGN KEY (narrator_id) REFERENCES narrator (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE edition ADD format VARCHAR(16) DEFAULT \'print\' NOT NULL, ADD asin VARCHAR(10) DEFAULT NULL, ADD duration_minutes INT DEFAULT NULL, CHANGE page_count page_count INT DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX edition_asin ON edition (asin)');
        $this->addSql('ALTER TABLE reading RENAME COLUMN current_page TO current_position, RENAME COLUMN stopped_at_page TO stopped_at_position, ADD edition_id INT DEFAULT NULL');
        $this->addSql('UPDATE reading INNER JOIN user_book ON user_book.id = reading.user_book_id SET reading.edition_id = user_book.edition_id');
        $this->addSql('ALTER TABLE reading MODIFY edition_id INT NOT NULL');
        $this->addSql('ALTER TABLE reading ADD CONSTRAINT FK_C11AFC4174281A5E FOREIGN KEY (edition_id) REFERENCES edition (id) ON DELETE RESTRICT');
        $this->addSql('CREATE INDEX IDX_C11AFC4174281A5E ON reading (edition_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE reading DROP FOREIGN KEY FK_C11AFC4174281A5E');
        $this->addSql('DROP INDEX IDX_C11AFC4174281A5E ON reading');
        $this->addSql('ALTER TABLE reading DROP edition_id, RENAME COLUMN current_position TO current_page, RENAME COLUMN stopped_at_position TO stopped_at_page');
        $this->addSql('DROP TABLE edition_narrator');
        $this->addSql('DROP TABLE narrator');
        $this->addSql('DROP INDEX edition_asin ON edition');
        // An audio edition has no pages to go back with: the catalogue is the fixtures' to fill again.
        $this->addSql('DELETE FROM user_book');
        $this->addSql('DELETE FROM edition WHERE format = \'audio\'');
        $this->addSql('ALTER TABLE edition DROP format, DROP asin, DROP duration_minutes, CHANGE page_count page_count INT NOT NULL');
    }
}
