<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260615000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create jwt_blocklist table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE jwt_blocklist (id SERIAL NOT NULL, jti VARCHAR(64) NOT NULL, expires_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_JWT_BLOCKLIST_JTI ON jwt_blocklist (jti)');
        $this->addSql('CREATE INDEX IDX_JWT_BLOCKLIST_EXPIRES ON jwt_blocklist (expires_at)');
        $this->addSql('COMMENT ON COLUMN jwt_blocklist.expires_at IS \'(DC2Type:datetime_immutable)\'');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE jwt_blocklist');
    }
}
