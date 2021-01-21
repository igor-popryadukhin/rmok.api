<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20210121143512 extends AbstractMigration
{
    public function getDescription() : string
    {
        return '';
    }

    public function up(Schema $schema) : void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE UNIQUE INDEX UNIQ_EEA6C177AA08CB10 ON users_pbx_configurations (login)');
        $this->addSql('CREATE UNIQUE INDEX PBX_CONFIG_UNIQUE ON users_pbx_configurations (server, login)');
    }

    public function down(Schema $schema) : void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX UNIQ_EEA6C177AA08CB10 ON users_pbx_configurations');
        $this->addSql('DROP INDEX PBX_CONFIG_UNIQUE ON users_pbx_configurations');
    }
}
