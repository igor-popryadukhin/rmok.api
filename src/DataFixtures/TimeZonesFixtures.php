<?php

namespace App\DataFixtures;

use App\Entity\TimeZone;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class TimeZonesFixtures extends Fixture implements FixtureGroupInterface
{
    /**
     * @param \Doctrine\Persistence\ObjectManager $manager
     *
     * @return void
     */
    public function load(ObjectManager $manager): void
    {
        $codes = file_get_contents(__DIR__ . "/../../static/timezones.json");
        $timezones = json_decode($codes, true);

        foreach ($timezones as $item) {
            $timezone = new TimeZone($item["Name"]);
            $timezone->setNameLocal($item["NameLocal"]);
            $timezone->setOffsetWinter($item["OffsetWinter"]);
            $timezone->setOffsetSummer($item["OffsetSummer"]);
            $timezone->setOffsetString($item["OffsetString"]);

            $manager->persist($timezone);
        }

        $manager->flush();
    }

    /**
     * This method must return an array of groups
     * on which the implementing class belongs to
     *
     * @return string[]
     */
    public static function getGroups(): array
    {
        return ["handbooks"];
    }
}
