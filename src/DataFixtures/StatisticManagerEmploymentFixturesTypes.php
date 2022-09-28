<?php

namespace App\DataFixtures;

use App\Classes\Faker;
use App\Entity;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class StatisticManagerEmploymentFixturesTypes extends Fixture implements FixtureGroupInterface
{
    public static array $types = [
        [
            'reference' => 'acdb2260-bad5-4e89-a85f-d35144a23907',
            'name' => 'В режиме ожиданий',
            'key' => 'idle',
            'color' => '',
        ],
        [
            'reference' => 'e36b2e35-cc5c-44e8-b014-cd748b3be5a6',
            'name' => 'На перерыве',
            'key' => 'away',
            'color' => '',
        ],
        [
            'reference' => '7d87ccef-aa2c-4bc5-b699-cbe44da6d3dc',
            'name' => 'Недоступен',
            'key' => 'dnd',
            'color' => '',
        ],
        [
            'reference' => '723d99f8-9c97-4384-8b1b-89d4c3a3165e',
            'name' => 'В разговоре',
            'key' => 'speaks',
            'color' => '',
        ],
        [
            'reference' => 'ae12a0c1-f0e5-4905-93bb-17a85356da15',
            'name' => 'Входящий вызов',
            'key' => 'incoming_ringing',
            'color' => '',
        ],
        [
            'reference' => '01926631-dd9e-4feb-a228-1181a9d4defe',
            'name' => 'Исходящий вызов',
            'key' => 'outgoing_ringing',
            'color' => '',
        ],
        [
            'reference' => 'b2cee044-07c0-4307-be62-ad03f6be55b9',
            'name' => 'Заполняет карточку',
            'key' => 'wrap_up',
            'color' => '',
        ],
    ];

    public function load(ObjectManager $manager)
    {
        foreach (self::$types as $type) {
            $statisticManagerEmploymentType = new Entity\StatisticManagerEmploymentType(
                name: $type['name'],
                key: $type['key'],
                color: Faker::instance()->rgbCssColor()
            );

            $this->setReference($type['reference'], $statisticManagerEmploymentType);

            $manager->persist($statisticManagerEmploymentType);
        }

        $manager->flush();
    }

    public static function getGroups(): array
    {
        return ['virgin'];
    }
}
