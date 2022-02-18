<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20220218100642 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE contacts_last_statuses');
        $this->addSql('DROP TABLE organizations_to_tags');
        $this->addSql('DROP TABLE statistic_calls_count');
        $this->addSql('DROP TABLE users_roles');
        $this->addSql('ALTER TABLE contacts_details ADD value_hash VARCHAR(32) NOT NULL');
        $this->addSql('CREATE INDEX IDX_F88E07D778573961 ON contacts_details (value_hash)');
        $this->addSql('UPDATE contacts_details SET value_hash = MD5(`value`)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE contacts_last_statuses (contact_id BIGINT NOT NULL, project_id BIGINT NOT NULL, status_id INT DEFAULT NULL, INDEX IDX_220C021B166D1F9C (project_id), INDEX IDX_220C021B6BF700BD (status_id), INDEX IDX_220C021BE7A1254A (contact_id), UNIQUE INDEX UNIQ_220C021BE7A1254A166D1F9C (contact_id, project_id), PRIMARY KEY(contact_id, project_id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE organizations_to_tags (organization_id INT NOT NULL, tag_id BIGINT NOT NULL, INDEX IDX_77C7D78132C8A3DE (organization_id), INDEX IDX_77C7D781BAD26311 (tag_id), PRIMARY KEY(organization_id, tag_id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE statistic_calls_count (id BIGINT AUTO_INCREMENT NOT NULL, user_id INT DEFAULT NULL, value INT NOT NULL, date DATE NOT NULL, INDEX IDX_F375274DA76ED395 (user_id), UNIQUE INDEX UNIQ_F375274DA76ED395AA9E377A (user_id, date), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE users_roles (id INT AUTO_INCREMENT NOT NULL, organization_id INT DEFAULT NULL, name VARCHAR(255) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, value VARCHAR(255) CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_unicode_ci`, INDEX IDX_51498A8E32C8A3DE (organization_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE contacts_last_statuses ADD CONSTRAINT FK_220C021B166D1F9C FOREIGN KEY (project_id) REFERENCES projects (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE contacts_last_statuses ADD CONSTRAINT FK_220C021B6BF700BD FOREIGN KEY (status_id) REFERENCES statuses (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE contacts_last_statuses ADD CONSTRAINT FK_220C021BE7A1254A FOREIGN KEY (contact_id) REFERENCES contacts (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE statistic_calls_count ADD CONSTRAINT FK_F375274DA76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE users_roles ADD CONSTRAINT FK_51498A8E32C8A3DE FOREIGN KEY (organization_id) REFERENCES organizations (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('DROP INDEX IDX_F88E07D778573961 ON contacts_details');
        $this->addSql('ALTER TABLE contacts_details DROP value_hash');
    }
}
