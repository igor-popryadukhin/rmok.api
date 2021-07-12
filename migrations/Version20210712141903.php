<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20210712141903 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Справочник стран';
    }

    public function up(Schema $schema): void
    {
        $codes = file_get_contents(__DIR__ . "../../static/country-codes.json");
        $data = json_decode($codes, true);

        foreach ($data as $val) {
            $this->addSql('INSERT INTO countries (`name`, `name_eng`, `code`, `calling_code`, `region`) VALUES (?,?,?,?,?)', [
                $val["name"],
                $val["name2"],
                $val["country_code"],
                $val["country_calling_code"],
                $val["region"]
            ]);
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('TRUNCATE TABLE countries');
    }

}
