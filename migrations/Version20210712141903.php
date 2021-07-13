<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use function Symfony\Component\String\u;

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
        $codes = file_get_contents(__DIR__ . "../../static/countries_ISO3166.json");
        $data = json_decode($codes, true);

        foreach ($data as $val) {
            $this->addSql('INSERT INTO countries (`name`, `full_name`, `code`) VALUES (?,?,?)', [
                u(mb_strtolower($val["SHORTNAME"]))->title(),
                $val["FULLNAME"] ?? null,
                $val["ALFA2"],
            ]);
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('TRUNCATE TABLE countries');
    }

}
