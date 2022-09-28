<?php

namespace App\DataFixtures;

use App\Entity\TimeZone;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class TimeZonesFixtures extends Fixture implements FixtureGroupInterface
{
    public function load(ObjectManager $manager): void
    {
        foreach (DateTimeZone::listIdentifiers() as $identifier) {
            $winter = new DateTimeImmutable('2022-12-21', new DateTimeZone($identifier));
            $summer = new DateTimeImmutable('2022-06-21', new DateTimeZone($identifier));

            $timezone = new TimeZone($identifier);
            $timezone->setOffsetWinter($winter->getOffset());
            $timezone->setOffsetSummer($summer->getOffset());
            $timezone->setOffsetString(sprintf('%s (%s)', $winter->format('T'), $summer->format('T')));

            $this->setReference($identifier, $timezone);

            $manager->persist($timezone);
        }

        $manager->flush();
    }

    public static function getGroups(): array
    {
        return ['virgin'];
    }
}
