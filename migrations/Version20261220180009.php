<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Mental arithmetic: the sessions and their calculations, and the experience a calculation
 * answered right earns. Schema only.
 */
final class Version20261220180009 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Mental arithmetic';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE arithmetic_question (id INT AUTO_INCREMENT NOT NULL, expression VARCHAR(64) NOT NULL, answer_in_tenths INT NOT NULL, given_answer_in_tenths INT DEFAULT NULL, is_right TINYINT DEFAULT NULL, asked_at DATETIME NOT NULL, answered_at DATETIME DEFAULT NULL, created_at DATETIME DEFAULT NULL, updated_at DATETIME DEFAULT NULL, session_id INT NOT NULL, INDEX IDX_5EA9AA13613FECDF (session_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE arithmetic_session (id INT AUTO_INCREMENT NOT NULL, level SMALLINT NOT NULL, started_at DATETIME NOT NULL, right_answer_count INT NOT NULL, answer_count INT NOT NULL, created_at DATETIME DEFAULT NULL, updated_at DATETIME DEFAULT NULL, owner_id INT NOT NULL, INDEX arithmetic_session_owner_level (owner_id, level), INDEX IDX_3673BB937E3C61F9 (owner_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE arithmetic_question ADD CONSTRAINT FK_5EA9AA13613FECDF FOREIGN KEY (session_id) REFERENCES arithmetic_session (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE arithmetic_session ADD CONSTRAINT FK_3673BB937E3C61F9 FOREIGN KEY (owner_id) REFERENCES user_account (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE experience_gain ADD arithmetic_question_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE experience_gain ADD CONSTRAINT FK_8485E21D83C39768 FOREIGN KEY (arithmetic_question_id) REFERENCES arithmetic_question (id) ON DELETE CASCADE');
        $this->addSql('CREATE INDEX IDX_8485E21D83C39768 ON experience_gain (arithmetic_question_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE arithmetic_question DROP FOREIGN KEY FK_5EA9AA13613FECDF');
        $this->addSql('ALTER TABLE arithmetic_session DROP FOREIGN KEY FK_3673BB937E3C61F9');
        $this->addSql('DROP TABLE arithmetic_question');
        $this->addSql('DROP TABLE arithmetic_session');
        $this->addSql('ALTER TABLE experience_gain DROP FOREIGN KEY FK_8485E21D83C39768');
        $this->addSql('DROP INDEX IDX_8485E21D83C39768 ON experience_gain');
        $this->addSql('ALTER TABLE experience_gain DROP arithmetic_question_id');
    }
}
