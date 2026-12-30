<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261230220417 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create source and vnc_source tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE source (id UUID NOT NULL, name VARCHAR(180) NOT NULL, enabled BOOLEAN NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, type VARCHAR(20) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_SOURCE_NAME ON source (name)');
        $this->addSql('CREATE TABLE vnc_source (host VARCHAR(255) NOT NULL, port INT NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE vnc_source ADD CONSTRAINT FK_E9CD2749BF396750 FOREIGN KEY (id) REFERENCES source (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE vnc_source DROP CONSTRAINT FK_E9CD2749BF396750');
        $this->addSql('DROP TABLE source');
        $this->addSql('DROP TABLE vnc_source');
    }
}
