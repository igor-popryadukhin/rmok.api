<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20220222074208 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE contacts_integrations DROP FOREIGN KEY FK_E07CA47132C8A3DE');
        $this->addSql('DROP INDEX IDX_E07CA47132C8A3DE ON contacts_integrations');
        $this->addSql('ALTER TABLE contacts_integrations DROP organization_id');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_5C93B3A4AC71359D ON projects (queue_number)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE contacts_integrations ADD organization_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE contacts_integrations ADD CONSTRAINT FK_E07CA47132C8A3DE FOREIGN KEY (organization_id) REFERENCES organizations (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('CREATE INDEX IDX_E07CA47132C8A3DE ON contacts_integrations (organization_id)');
        $this->addSql('DROP INDEX UNIQ_5C93B3A4AC71359D ON projects');
    }
}
