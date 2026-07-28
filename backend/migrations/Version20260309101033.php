<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260309101033 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE formation ADD public_visé VARCHAR(255) NOT NULL');
        $this->addSql('ALTER TABLE formation ADD rythm VARCHAR(255) NOT NULL');
        $this->addSql('ALTER TABLE formation ADD place VARCHAR(255) NOT NULL');
        $this->addSql('ALTER TABLE formation ADD price INT NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE formation DROP public_visé');
        $this->addSql('ALTER TABLE formation DROP rythm');
        $this->addSql('ALTER TABLE formation DROP place');
        $this->addSql('ALTER TABLE formation DROP price');
    }
}
