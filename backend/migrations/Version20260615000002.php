<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260615000002 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add createdAt and updatedAt to convention, formation and user tables';
    }

    public function up(Schema $schema): void
    {
        $now = (new \DateTimeImmutable())->format('Y-m-d H:i:s');

        $this->addSql("ALTER TABLE convention ADD created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT '$now'");
        $this->addSql("ALTER TABLE convention ADD updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT '$now'");
        $this->addSql("ALTER TABLE convention ALTER created_at DROP DEFAULT");
        $this->addSql("ALTER TABLE convention ALTER updated_at DROP DEFAULT");
        $this->addSql("COMMENT ON COLUMN convention.created_at IS '(DC2Type:datetime_immutable)'");
        $this->addSql("COMMENT ON COLUMN convention.updated_at IS '(DC2Type:datetime_immutable)'");

        $this->addSql("ALTER TABLE formation ADD created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT '$now'");
        $this->addSql("ALTER TABLE formation ADD updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT '$now'");
        $this->addSql("ALTER TABLE formation ALTER created_at DROP DEFAULT");
        $this->addSql("ALTER TABLE formation ALTER updated_at DROP DEFAULT");
        $this->addSql("COMMENT ON COLUMN formation.created_at IS '(DC2Type:datetime_immutable)'");
        $this->addSql("COMMENT ON COLUMN formation.updated_at IS '(DC2Type:datetime_immutable)'");

        $this->addSql("ALTER TABLE \"user\" ADD created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT '$now'");
        $this->addSql("ALTER TABLE \"user\" ADD updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT '$now'");
        $this->addSql("ALTER TABLE \"user\" ALTER created_at DROP DEFAULT");
        $this->addSql("ALTER TABLE \"user\" ALTER updated_at DROP DEFAULT");
        $this->addSql("COMMENT ON COLUMN \"user\".created_at IS '(DC2Type:datetime_immutable)'");
        $this->addSql("COMMENT ON COLUMN \"user\".updated_at IS '(DC2Type:datetime_immutable)'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE convention DROP created_at, DROP updated_at');
        $this->addSql('ALTER TABLE formation DROP created_at, DROP updated_at');
        $this->addSql('ALTER TABLE "user" DROP created_at, DROP updated_at');
    }
}
