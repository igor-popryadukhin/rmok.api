<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20210120085722 extends AbstractMigration
{
    public function getDescription() : string
    {
        return '';
    }

    public function up(Schema $schema) : void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE contacts (id BIGINT AUTO_INCREMENT NOT NULL, default_phone_id BIGINT DEFAULT NULL, responsible_id INT DEFAULT NULL, project_id BIGINT DEFAULT NULL, organization_id INT DEFAULT NULL, first_name VARCHAR(255) NOT NULL, last_name VARCHAR(255) NOT NULL, middle_name VARCHAR(255) DEFAULT NULL, city VARCHAR(255) DEFAULT NULL, region VARCHAR(255) DEFAULT NULL, address VARCHAR(255) DEFAULT NULL, notes LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, calling TINYINT(1) NOT NULL, external_id VARCHAR(255) DEFAULT NULL, UNIQUE INDEX UNIQ_334015733D371385 (default_phone_id), INDEX IDX_33401573602AD315 (responsible_id), INDEX IDX_33401573166D1F9C (project_id), INDEX IDX_3340157332C8A3DE (organization_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE contacts_emails (id BIGINT AUTO_INCREMENT NOT NULL, contact_id BIGINT DEFAULT NULL, value VARCHAR(255) NOT NULL, label VARCHAR(255) DEFAULT NULL, INDEX IDX_81445949E7A1254A (contact_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE contacts_history (id BIGINT AUTO_INCREMENT NOT NULL, contact_id BIGINT DEFAULT NULL, owner_id INT DEFAULT NULL, status_id INT DEFAULT NULL, session_start_time DATETIME DEFAULT NULL, session_end_time DATETIME DEFAULT NULL, call_start_time DATETIME DEFAULT NULL, call_end_time DATETIME DEFAULT NULL, direction TINYINT(3) DEFAULT NULL COMMENT \'(DC2Type:contact_call_direction_type)\', originator TINYINT(3) DEFAULT NULL COMMENT \'(DC2Type:contact_call_originator_type)\', cause TINYINT(3) DEFAULT \'0\' COMMENT \'(DC2Type:contact_call_cause_type)\', target VARCHAR(255) DEFAULT NULL, comment LONGTEXT DEFAULT NULL, status_result VARCHAR(100) DEFAULT NULL, status_color VARCHAR(9) DEFAULT NULL, `type` TINYINT(3) DEFAULT NULL COMMENT \'(DC2Type:contact_history_type)\', created_at DATETIME DEFAULT NULL, audio_recording_id VARCHAR(36) DEFAULT NULL, INDEX IDX_AD127C16E7A1254A (contact_id), INDEX IDX_AD127C167E3C61F9 (owner_id), INDEX IDX_AD127C166BF700BD (status_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE contacts_phones (id BIGINT AUTO_INCREMENT NOT NULL, contact_id BIGINT DEFAULT NULL, country_calling_code VARCHAR(3) NOT NULL, country_code VARCHAR(2) NOT NULL, raw VARCHAR(20) NOT NULL, international VARCHAR(50) NOT NULL, label VARCHAR(255) DEFAULT NULL, INDEX IDX_2EED9FEEE7A1254A (contact_id), INDEX CONTACT_PHONES_INDEX (raw), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE organizations (id INT AUTO_INCREMENT NOT NULL, responsible_id INT DEFAULT NULL, name VARCHAR(255) NOT NULL, site VARCHAR(255) DEFAULT NULL, sphere_activity LONGTEXT DEFAULT NULL, inn VARCHAR(255) DEFAULT NULL, cpp VARCHAR(255) DEFAULT NULL, phone VARCHAR(255) DEFAULT NULL, email VARCHAR(255) DEFAULT NULL, city VARCHAR(255) DEFAULT NULL, address VARCHAR(255) DEFAULT NULL, region VARCHAR(255) DEFAULT NULL, description LONGTEXT DEFAULT NULL, to_remove TINYINT(1) DEFAULT \'0\', web_hook_first VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_427C1C7F444F97DD (phone), UNIQUE INDEX UNIQ_427C1C7FE7927C74 (email), INDEX IDX_427C1C7F602AD315 (responsible_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE organizations_tags (id BIGINT AUTO_INCREMENT NOT NULL, organization_id INT DEFAULT NULL, name VARCHAR(255) NOT NULL, INDEX IDX_CC70C7B732C8A3DE (organization_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE projects (id BIGINT AUTO_INCREMENT NOT NULL, organization_id INT DEFAULT NULL, name VARCHAR(255) NOT NULL, comment LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, INDEX IDX_5C93B3A432C8A3DE (organization_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE projects_to_users (project_id BIGINT NOT NULL, user_id INT NOT NULL, INDEX IDX_75227730166D1F9C (project_id), INDEX IDX_75227730A76ED395 (user_id), PRIMARY KEY(project_id, user_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE statuses (id INT AUTO_INCREMENT NOT NULL, group_id INT DEFAULT NULL, name VARCHAR(100) NOT NULL, action TINYINT(1) DEFAULT NULL COMMENT \'(DC2Type:status_action)\', INDEX IDX_4BF01E11FE54D947 (group_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE statuses_groups (id INT AUTO_INCREMENT NOT NULL, organization_id INT DEFAULT NULL, project_id BIGINT DEFAULT NULL, name VARCHAR(50) NOT NULL, color VARCHAR(9) DEFAULT NULL, INDEX IDX_F50AA50332C8A3DE (organization_id), INDEX IDX_F50AA503166D1F9C (project_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE tasks (id INT AUTO_INCREMENT NOT NULL, user_id INT DEFAULT NULL, author_id INT DEFAULT NULL, organization_id INT DEFAULT NULL, contact_id BIGINT DEFAULT NULL, description LONGTEXT DEFAULT NULL, `type` TINYINT(1) NOT NULL COMMENT \'(DC2Type:task_type)\', planned_for DATETIME NOT NULL, done TINYINT(1) NOT NULL, created_at DATETIME NOT NULL, INDEX IDX_50586597A76ED395 (user_id), INDEX IDX_50586597F675F31B (author_id), INDEX IDX_5058659732C8A3DE (organization_id), INDEX IDX_50586597E7A1254A (contact_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE users (id INT AUTO_INCREMENT NOT NULL, group_id INT DEFAULT NULL, role_id ENUM(\'r_admin\',\'r_leader_cc\',\'r_team_leader\',\'r_operator\') DEFAULT NULL COMMENT \'(DC2Type:role)\', organization_id INT DEFAULT NULL, project_id BIGINT DEFAULT NULL, login VARCHAR(255) NOT NULL, password VARCHAR(255) NOT NULL, email VARCHAR(255) DEFAULT NULL, phone VARCHAR(50) DEFAULT NULL, first_name VARCHAR(255) DEFAULT NULL, last_name VARCHAR(255) DEFAULT NULL, middle_name VARCHAR(255) DEFAULT NULL, userpic VARCHAR(255) DEFAULT NULL, attributes LONGTEXT NOT NULL COMMENT \'(DC2Type:array)\', refresh_token VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, locked_at DATETIME DEFAULT NULL, is_locked TINYINT(1) NOT NULL, UNIQUE INDEX UNIQ_1483A5E9AA08CB10 (login), UNIQUE INDEX UNIQ_1483A5E9E7927C74 (email), UNIQUE INDEX UNIQ_1483A5E9444F97DD (phone), INDEX IDX_1483A5E9FE54D947 (group_id), INDEX IDX_1483A5E9D60322AC (role_id), INDEX IDX_1483A5E932C8A3DE (organization_id), INDEX IDX_1483A5E9166D1F9C (project_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE users_group (id INT AUTO_INCREMENT NOT NULL, team_leader_id INT DEFAULT NULL, organization_id INT DEFAULT NULL, name VARCHAR(255) NOT NULL, INDEX IDX_8AB7E08CC4105033 (team_leader_id), INDEX IDX_8AB7E08C32C8A3DE (organization_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE users_pbx_configurations (user_id INT NOT NULL, server VARCHAR(255) NOT NULL, port INT NOT NULL, display_name VARCHAR(255) DEFAULT NULL, login VARCHAR(255) NOT NULL, password VARCHAR(255) NOT NULL, PRIMARY KEY(user_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE users_roles (id ENUM(\'r_admin\',\'r_leader_cc\',\'r_team_leader\',\'r_operator\') NOT NULL COMMENT \'(DC2Type:role)\', name VARCHAR(255) NOT NULL, attributes LONGTEXT NOT NULL COMMENT \'(DC2Type:array)\', PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE contacts ADD CONSTRAINT FK_334015733D371385 FOREIGN KEY (default_phone_id) REFERENCES contacts_phones (id)');
        $this->addSql('ALTER TABLE contacts ADD CONSTRAINT FK_33401573602AD315 FOREIGN KEY (responsible_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE contacts ADD CONSTRAINT FK_33401573166D1F9C FOREIGN KEY (project_id) REFERENCES projects (id)');
        $this->addSql('ALTER TABLE contacts ADD CONSTRAINT FK_3340157332C8A3DE FOREIGN KEY (organization_id) REFERENCES organizations (id)');
        $this->addSql('ALTER TABLE contacts_emails ADD CONSTRAINT FK_81445949E7A1254A FOREIGN KEY (contact_id) REFERENCES contacts (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE contacts_history ADD CONSTRAINT FK_AD127C16E7A1254A FOREIGN KEY (contact_id) REFERENCES contacts (id)');
        $this->addSql('ALTER TABLE contacts_history ADD CONSTRAINT FK_AD127C167E3C61F9 FOREIGN KEY (owner_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE contacts_history ADD CONSTRAINT FK_AD127C166BF700BD FOREIGN KEY (status_id) REFERENCES statuses (id)');
        $this->addSql('ALTER TABLE contacts_phones ADD CONSTRAINT FK_2EED9FEEE7A1254A FOREIGN KEY (contact_id) REFERENCES contacts (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE organizations ADD CONSTRAINT FK_427C1C7F602AD315 FOREIGN KEY (responsible_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE organizations_tags ADD CONSTRAINT FK_CC70C7B732C8A3DE FOREIGN KEY (organization_id) REFERENCES organizations (id)');
        $this->addSql('ALTER TABLE projects ADD CONSTRAINT FK_5C93B3A432C8A3DE FOREIGN KEY (organization_id) REFERENCES organizations (id)');
        $this->addSql('ALTER TABLE projects_to_users ADD CONSTRAINT FK_75227730166D1F9C FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE projects_to_users ADD CONSTRAINT FK_75227730A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE statuses ADD CONSTRAINT FK_4BF01E11FE54D947 FOREIGN KEY (group_id) REFERENCES statuses_groups (id)');
        $this->addSql('ALTER TABLE statuses_groups ADD CONSTRAINT FK_F50AA50332C8A3DE FOREIGN KEY (organization_id) REFERENCES organizations (id)');
        $this->addSql('ALTER TABLE statuses_groups ADD CONSTRAINT FK_F50AA503166D1F9C FOREIGN KEY (project_id) REFERENCES projects (id)');
        $this->addSql('ALTER TABLE tasks ADD CONSTRAINT FK_50586597A76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE tasks ADD CONSTRAINT FK_50586597F675F31B FOREIGN KEY (author_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE tasks ADD CONSTRAINT FK_5058659732C8A3DE FOREIGN KEY (organization_id) REFERENCES organizations (id)');
        $this->addSql('ALTER TABLE tasks ADD CONSTRAINT FK_50586597E7A1254A FOREIGN KEY (contact_id) REFERENCES contacts (id)');
        $this->addSql('ALTER TABLE users ADD CONSTRAINT FK_1483A5E9FE54D947 FOREIGN KEY (group_id) REFERENCES users_group (id)');
        $this->addSql('ALTER TABLE users ADD CONSTRAINT FK_1483A5E9D60322AC FOREIGN KEY (role_id) REFERENCES users_roles (id)');
        $this->addSql('ALTER TABLE users ADD CONSTRAINT FK_1483A5E932C8A3DE FOREIGN KEY (organization_id) REFERENCES organizations (id)');
        $this->addSql('ALTER TABLE users ADD CONSTRAINT FK_1483A5E9166D1F9C FOREIGN KEY (project_id) REFERENCES projects (id)');
        $this->addSql('ALTER TABLE users_group ADD CONSTRAINT FK_8AB7E08CC4105033 FOREIGN KEY (team_leader_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE users_group ADD CONSTRAINT FK_8AB7E08C32C8A3DE FOREIGN KEY (organization_id) REFERENCES organizations (id)');
        $this->addSql('ALTER TABLE users_pbx_configurations ADD CONSTRAINT FK_EEA6C177A76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
    }

    public function down(Schema $schema) : void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE contacts_emails DROP FOREIGN KEY FK_81445949E7A1254A');
        $this->addSql('ALTER TABLE contacts_history DROP FOREIGN KEY FK_AD127C16E7A1254A');
        $this->addSql('ALTER TABLE contacts_phones DROP FOREIGN KEY FK_2EED9FEEE7A1254A');
        $this->addSql('ALTER TABLE tasks DROP FOREIGN KEY FK_50586597E7A1254A');
        $this->addSql('ALTER TABLE contacts DROP FOREIGN KEY FK_334015733D371385');
        $this->addSql('ALTER TABLE contacts DROP FOREIGN KEY FK_3340157332C8A3DE');
        $this->addSql('ALTER TABLE organizations_tags DROP FOREIGN KEY FK_CC70C7B732C8A3DE');
        $this->addSql('ALTER TABLE projects DROP FOREIGN KEY FK_5C93B3A432C8A3DE');
        $this->addSql('ALTER TABLE statuses_groups DROP FOREIGN KEY FK_F50AA50332C8A3DE');
        $this->addSql('ALTER TABLE tasks DROP FOREIGN KEY FK_5058659732C8A3DE');
        $this->addSql('ALTER TABLE users DROP FOREIGN KEY FK_1483A5E932C8A3DE');
        $this->addSql('ALTER TABLE users_group DROP FOREIGN KEY FK_8AB7E08C32C8A3DE');
        $this->addSql('ALTER TABLE contacts DROP FOREIGN KEY FK_33401573166D1F9C');
        $this->addSql('ALTER TABLE projects_to_users DROP FOREIGN KEY FK_75227730166D1F9C');
        $this->addSql('ALTER TABLE statuses_groups DROP FOREIGN KEY FK_F50AA503166D1F9C');
        $this->addSql('ALTER TABLE users DROP FOREIGN KEY FK_1483A5E9166D1F9C');
        $this->addSql('ALTER TABLE contacts_history DROP FOREIGN KEY FK_AD127C166BF700BD');
        $this->addSql('ALTER TABLE statuses DROP FOREIGN KEY FK_4BF01E11FE54D947');
        $this->addSql('ALTER TABLE contacts DROP FOREIGN KEY FK_33401573602AD315');
        $this->addSql('ALTER TABLE contacts_history DROP FOREIGN KEY FK_AD127C167E3C61F9');
        $this->addSql('ALTER TABLE organizations DROP FOREIGN KEY FK_427C1C7F602AD315');
        $this->addSql('ALTER TABLE projects_to_users DROP FOREIGN KEY FK_75227730A76ED395');
        $this->addSql('ALTER TABLE tasks DROP FOREIGN KEY FK_50586597A76ED395');
        $this->addSql('ALTER TABLE tasks DROP FOREIGN KEY FK_50586597F675F31B');
        $this->addSql('ALTER TABLE users_group DROP FOREIGN KEY FK_8AB7E08CC4105033');
        $this->addSql('ALTER TABLE users_pbx_configurations DROP FOREIGN KEY FK_EEA6C177A76ED395');
        $this->addSql('ALTER TABLE users DROP FOREIGN KEY FK_1483A5E9FE54D947');
        $this->addSql('ALTER TABLE users DROP FOREIGN KEY FK_1483A5E9D60322AC');
        $this->addSql('DROP TABLE contacts');
        $this->addSql('DROP TABLE contacts_emails');
        $this->addSql('DROP TABLE contacts_history');
        $this->addSql('DROP TABLE contacts_phones');
        $this->addSql('DROP TABLE organizations');
        $this->addSql('DROP TABLE organizations_tags');
        $this->addSql('DROP TABLE projects');
        $this->addSql('DROP TABLE projects_to_users');
        $this->addSql('DROP TABLE statuses');
        $this->addSql('DROP TABLE statuses_groups');
        $this->addSql('DROP TABLE tasks');
        $this->addSql('DROP TABLE users');
        $this->addSql('DROP TABLE users_group');
        $this->addSql('DROP TABLE users_pbx_configurations');
        $this->addSql('DROP TABLE users_roles');
    }
}
