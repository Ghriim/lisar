<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * A book's community rating: the average of its readers' ratings, and how many they are, worked out
 * again at each rating by RefreshBookRatingEventHandler.
 */
final class Version20261220100520 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'A book\'s community rating: its average and its count';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE book ADD rating_average DOUBLE PRECISION DEFAULT NULL, ADD rating_count INT DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE book DROP rating_average, DROP rating_count');
    }
}
