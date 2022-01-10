<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20220108002328 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE organizations_to_tags');
        $this->addSql('ALTER TABLE users ADD timezone_id SMALLINT DEFAULT NULL');
        $this->addSql('ALTER TABLE users ADD CONSTRAINT FK_1483A5E93FE997DE FOREIGN KEY (timezone_id) REFERENCES time_zones (id)');
        $this->addSql('CREATE INDEX IDX_1483A5E93FE997DE ON users (timezone_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE organizations_to_tags (organization_id INT NOT NULL, tag_id BIGINT NOT NULL, INDEX IDX_77C7D78132C8A3DE (organization_id), INDEX IDX_77C7D781BAD26311 (tag_id), PRIMARY KEY(organization_id, tag_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE users DROP FOREIGN KEY FK_1483A5E93FE997DE');
        $this->addSql('DROP INDEX IDX_1483A5E93FE997DE ON users');
        $this->addSql('ALTER TABLE users DROP timezone_id');
    }
}
