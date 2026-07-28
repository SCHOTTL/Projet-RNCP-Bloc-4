<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260527000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Make formateur cv and insurance columns nullable';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE formateur ALTER COLUMN cv DROP NOT NULL');
        $this->addSql('ALTER TABLE formateur ALTER COLUMN insurance DROP NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE formateur ALTER COLUMN cv SET NOT NULL');
        $this->addSql('ALTER TABLE formateur ALTER COLUMN insurance SET NOT NULL');
    }
}
