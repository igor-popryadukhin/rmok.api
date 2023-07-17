<?php



namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20220924114151 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE autodialer_logs DROP FOREIGN KEY FK_971EC16E339CCA0F');
        $this->addSql('DROP TABLE autodialer_logs');
        $this->addSql('DROP TABLE autodialer_params');
        $this->addSql('DROP TABLE autodialer_unanswered_calls');
        $this->addSql('DROP TABLE contacts_emails');
        $this->addSql('DROP TABLE contacts_last_statuses');
        $this->addSql('DROP TABLE organizations_tags');
        $this->addSql('DROP TABLE organizations_to_tags');
        $this->addSql('DROP TABLE permissions');
        $this->addSql('DROP TABLE phone_numbers_plan');
        $this->addSql('DROP TABLE projects_to_users');
        $this->addSql('DROP TABLE stats_activities');
        $this->addSql('ALTER TABLE autodialers_journal CHANGE owner_id owner_id CHAR(36) DEFAULT NULL COMMENT \'(DC2Type:uuid)\'');
        $this->addSql('ALTER TABLE autodialers_operators CHANGE user_id user_id CHAR(36) DEFAULT NULL COMMENT \'(DC2Type:uuid)\'');
        $this->addSql('ALTER TABLE chat_messages CHANGE owner_id owner_id CHAR(36) DEFAULT NULL COMMENT \'(DC2Type:uuid)\'');
        $this->addSql('ALTER TABLE communication_quality CHANGE owner_id owner_id CHAR(36) DEFAULT NULL COMMENT \'(DC2Type:uuid)\'');
        $this->addSql('ALTER TABLE contacts CHANGE owner_id owner_id CHAR(36) DEFAULT NULL COMMENT \'(DC2Type:uuid)\'');
        $this->addSql('ALTER TABLE contacts_history CHANGE owner_id owner_id CHAR(36) DEFAULT NULL COMMENT \'(DC2Type:uuid)\'');
        $this->addSql('ALTER TABLE contacts_history_recent_calls CHANGE owner_id owner_id CHAR(36) DEFAULT NULL COMMENT \'(DC2Type:uuid)\'');
        $this->addSql('ALTER TABLE contacts_integrations CHANGE user_id user_id CHAR(36) DEFAULT NULL COMMENT \'(DC2Type:uuid)\'');
        $this->addSql('ALTER TABLE contacts_last_actions CHANGE owner_id owner_id CHAR(36) DEFAULT NULL COMMENT \'(DC2Type:uuid)\'');
        $this->addSql('ALTER TABLE logs CHANGE user_id user_id CHAR(36) DEFAULT NULL COMMENT \'(DC2Type:uuid)\'');
        $this->addSql('ALTER TABLE notifications CHANGE owner_id owner_id CHAR(36) DEFAULT NULL COMMENT \'(DC2Type:uuid)\'');
        $this->addSql('ALTER TABLE organizations CHANGE responsible_id responsible_id CHAR(36) DEFAULT NULL COMMENT \'(DC2Type:uuid)\'');
        $this->addSql('ALTER TABLE reports CHANGE owner_id owner_id CHAR(36) DEFAULT NULL COMMENT \'(DC2Type:uuid)\'');
        $this->addSql('ALTER TABLE statistics_managers_employments CHANGE user_id user_id CHAR(36) DEFAULT NULL COMMENT \'(DC2Type:uuid)\'');
        $this->addSql('ALTER TABLE tasks CHANGE owner_id owner_id CHAR(36) DEFAULT NULL COMMENT \'(DC2Type:uuid)\', CHANGE author_id author_id CHAR(36) DEFAULT NULL COMMENT \'(DC2Type:uuid)\'');
        $this->addSql('ALTER TABLE users CHANGE id id CHAR(36) NOT NULL COMMENT \'(DC2Type:uuid)\'');
        $this->addSql('ALTER TABLE users_to_projects CHANGE user_id user_id CHAR(36) NOT NULL COMMENT \'(DC2Type:uuid)\'');
        $this->addSql('ALTER TABLE users_group CHANGE team_leader_id team_leader_id CHAR(36) DEFAULT NULL COMMENT \'(DC2Type:uuid)\'');
        $this->addSql('ALTER TABLE users_to_groups CHANGE user_id user_id CHAR(36) NOT NULL COMMENT \'(DC2Type:uuid)\'');
        $this->addSql('ALTER TABLE users_pbx_configurations CHANGE user_id user_id CHAR(36) NOT NULL COMMENT \'(DC2Type:uuid)\'');
        $this->addSql('ALTER TABLE users_sessions CHANGE user_id user_id CHAR(36) DEFAULT NULL COMMENT \'(DC2Type:uuid)\'');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE autodialer_logs (id BIGINT AUTO_INCREMENT NOT NULL, organization_id INT DEFAULT NULL, project_id BIGINT DEFAULT NULL, owner_id INT DEFAULT NULL, params_id INT DEFAULT NULL, text VARCHAR(255) CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_unicode_ci`, created_at DATETIME NOT NULL, INDEX IDX_971EC16E166D1F9C (project_id), INDEX IDX_971EC16E32C8A3DE (organization_id), INDEX IDX_971EC16E339CCA0F (params_id), INDEX IDX_971EC16E7E3C61F9 (owner_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE autodialer_params (id INT AUTO_INCREMENT NOT NULL, organization_id INT DEFAULT NULL, project_id BIGINT DEFAULT NULL, name VARCHAR(255) CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_unicode_ci`, status TINYINT(1) NOT NULL COMMENT \'(DC2Type:autodialer_process_status_type)\', mode TINYINT(1) NOT NULL COMMENT \'(DC2Type:autodialer_mode_type)\', INDEX IDX_FCDAA8B0166D1F9C (project_id), INDEX IDX_FCDAA8B032C8A3DE (organization_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE autodialer_unanswered_calls (id BIGINT AUTO_INCREMENT NOT NULL, organization_id INT DEFAULT NULL, project_id BIGINT DEFAULT NULL, owner_id INT DEFAULT NULL, contact_id BIGINT DEFAULT NULL, created_at DATETIME NOT NULL, INDEX IDX_AFB19555166D1F9C (project_id), INDEX IDX_AFB1955532C8A3DE (organization_id), INDEX IDX_AFB195557E3C61F9 (owner_id), INDEX IDX_AFB19555E7A1254A (contact_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE contacts_emails (id BIGINT AUTO_INCREMENT NOT NULL, contact_id BIGINT DEFAULT NULL, value VARCHAR(255) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, label VARCHAR(255) CHARACTER SET utf8mb4 DEFAULT NULL COLLATE `utf8mb4_unicode_ci`, INDEX IDX_81445949E7A1254A (contact_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE contacts_last_statuses (contact_id BIGINT NOT NULL, owner_id INT NOT NULL, project_id BIGINT NOT NULL, status_id INT DEFAULT NULL, INDEX IDX_220C021B166D1F9C (project_id), INDEX IDX_220C021B6BF700BD (status_id), INDEX IDX_220C021B7E3C61F9 (owner_id), INDEX IDX_220C021BE7A1254A (contact_id), UNIQUE INDEX UNIQ_220C021BE7A1254A7E3C61F9166D1F9C (contact_id, owner_id, project_id), PRIMARY KEY(contact_id, owner_id, project_id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE organizations_tags (id BIGINT AUTO_INCREMENT NOT NULL, organization_id INT DEFAULT NULL, name VARCHAR(255) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, INDEX IDX_CC70C7B732C8A3DE (organization_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE organizations_to_tags (organization_id INT NOT NULL, tag_id BIGINT NOT NULL, INDEX IDX_77C7D78132C8A3DE (organization_id), INDEX IDX_77C7D781BAD26311 (tag_id), PRIMARY KEY(organization_id, tag_id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE permissions (value VARCHAR(100) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, role_id INT NOT NULL, INDEX IDX_2DEDCC6FD60322AC (role_id), PRIMARY KEY(value, role_id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE phone_numbers_plan (id BIGINT AUTO_INCREMENT NOT NULL, zone_number INT NOT NULL, phone_number_start BIGINT NOT NULL, phone_number_end BIGINT NOT NULL, operator_name VARCHAR(60) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, region VARCHAR(160) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_unicode_ci`, created_at DATETIME NOT NULL, timezone SMALLINT(5) DEFAULT NULL COMMENT \'(DC2Type:timezone)\', INDEX search_region_idx (zone_number, phone_number_start, phone_number_end), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE projects_to_users (project_id BIGINT NOT NULL, user_id INT NOT NULL, INDEX IDX_75227730166D1F9C (project_id), INDEX IDX_75227730A76ED395 (user_id), PRIMARY KEY(project_id, user_id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE stats_activities (id BIGINT AUTO_INCREMENT NOT NULL, organization_id INT DEFAULT NULL, group_id INT DEFAULT NULL, project_id BIGINT DEFAULT NULL, user_id INT DEFAULT NULL, name TINYINT(1) NOT NULL COMMENT \'(DC2Type:stats_activity_type)\', start_action_at DATETIME DEFAULT NULL, end_action_at DATETIME DEFAULT NULL, previous_diff INT DEFAULT 0, INDEX IDX_13433649166D1F9C (project_id), INDEX IDX_1343364932C8A3DE (organization_id), INDEX IDX_13433649A76ED395 (user_id), INDEX IDX_13433649FE54D947 (group_id), INDEX search_index_end_action_at (end_action_at), INDEX search_index_previous_diff (previous_diff), INDEX search_index_start_action_at (start_action_at), INDEX search_index_type (name), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE autodialer_logs ADD CONSTRAINT FK_971EC16E166D1F9C FOREIGN KEY (project_id) REFERENCES projects (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE autodialer_logs ADD CONSTRAINT FK_971EC16E32C8A3DE FOREIGN KEY (organization_id) REFERENCES organizations (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE autodialer_logs ADD CONSTRAINT FK_971EC16E339CCA0F FOREIGN KEY (params_id) REFERENCES autodialer_params (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE autodialer_logs ADD CONSTRAINT FK_971EC16E7E3C61F9 FOREIGN KEY (owner_id) REFERENCES users (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE autodialer_params ADD CONSTRAINT FK_FCDAA8B0166D1F9C FOREIGN KEY (project_id) REFERENCES projects (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE autodialer_params ADD CONSTRAINT FK_FCDAA8B032C8A3DE FOREIGN KEY (organization_id) REFERENCES organizations (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE autodialer_unanswered_calls ADD CONSTRAINT FK_AFB19555166D1F9C FOREIGN KEY (project_id) REFERENCES projects (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE autodialer_unanswered_calls ADD CONSTRAINT FK_AFB1955532C8A3DE FOREIGN KEY (organization_id) REFERENCES organizations (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE autodialer_unanswered_calls ADD CONSTRAINT FK_AFB195557E3C61F9 FOREIGN KEY (owner_id) REFERENCES users (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE autodialer_unanswered_calls ADD CONSTRAINT FK_AFB19555E7A1254A FOREIGN KEY (contact_id) REFERENCES contacts (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE contacts_emails ADD CONSTRAINT FK_81445949E7A1254A FOREIGN KEY (contact_id) REFERENCES contacts (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE contacts_last_statuses ADD CONSTRAINT FK_220C021B166D1F9C FOREIGN KEY (project_id) REFERENCES projects (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE contacts_last_statuses ADD CONSTRAINT FK_220C021B6BF700BD FOREIGN KEY (status_id) REFERENCES statuses (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE contacts_last_statuses ADD CONSTRAINT FK_220C021B7E3C61F9 FOREIGN KEY (owner_id) REFERENCES users (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE contacts_last_statuses ADD CONSTRAINT FK_220C021BE7A1254A FOREIGN KEY (contact_id) REFERENCES contacts (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE organizations_tags ADD CONSTRAINT FK_CC70C7B732C8A3DE FOREIGN KEY (organization_id) REFERENCES organizations (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE permissions ADD CONSTRAINT FK_2DEDCC6FD60322AC FOREIGN KEY (role_id) REFERENCES users_roles (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE projects_to_users ADD CONSTRAINT FK_75227730166D1F9C FOREIGN KEY (project_id) REFERENCES projects (id) ON UPDATE NO ACTION ON DELETE CASCADE');
        $this->addSql('ALTER TABLE projects_to_users ADD CONSTRAINT FK_75227730A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON UPDATE NO ACTION ON DELETE CASCADE');
        $this->addSql('ALTER TABLE stats_activities ADD CONSTRAINT FK_13433649166D1F9C FOREIGN KEY (project_id) REFERENCES projects (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE stats_activities ADD CONSTRAINT FK_1343364932C8A3DE FOREIGN KEY (organization_id) REFERENCES organizations (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE stats_activities ADD CONSTRAINT FK_13433649A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE stats_activities ADD CONSTRAINT FK_13433649FE54D947 FOREIGN KEY (group_id) REFERENCES users_group (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE autodialers_journal CHANGE owner_id owner_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE autodialers_operators CHANGE user_id user_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE chat_messages CHANGE owner_id owner_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE communication_quality CHANGE owner_id owner_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE contacts CHANGE owner_id owner_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE contacts_history CHANGE owner_id owner_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE contacts_history_recent_calls CHANGE owner_id owner_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE contacts_integrations CHANGE user_id user_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE contacts_last_actions CHANGE owner_id owner_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE logs CHANGE user_id user_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE notifications CHANGE owner_id owner_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE organizations CHANGE responsible_id responsible_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE reports CHANGE owner_id owner_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE statistics_managers_employments CHANGE user_id user_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE tasks CHANGE owner_id owner_id INT DEFAULT NULL, CHANGE author_id author_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE users CHANGE id id INT AUTO_INCREMENT NOT NULL');
        $this->addSql('ALTER TABLE users_group CHANGE team_leader_id team_leader_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE users_pbx_configurations CHANGE user_id user_id INT NOT NULL');
        $this->addSql('ALTER TABLE users_sessions CHANGE user_id user_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE users_to_groups CHANGE user_id user_id INT NOT NULL');
        $this->addSql('ALTER TABLE users_to_projects CHANGE user_id user_id INT NOT NULL');
    }
}
