<?php

namespace App\DataFixtures;

use App\Entity\Country;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class CountryFixtures extends Fixture
{
    public const COUNTRIES = [
        [
            'reference' => 'country:ru',
            'name' => 'Россия',
            'full_name' => 'Российская Федерация',
            'code' => 'RU',
        ],
        [
            'reference' => 'country:ua',
            'name' => 'Украина',
            'full_name' => 'Украина',
            'code' => 'UA',
        ],
        [
            'reference' => 'country:by',
            'name' => 'Беларусь',
            'full_name' => 'Республика Беларусь',
            'code' => 'BY',
        ],
        [
            'reference' => 'country:kz',
            'name' => 'Казахстан',
            'full_name' => 'Республика Казахстан',
            'code' => 'KZ',
        ],
    ];

    public function load(ObjectManager $manager)
    {
        foreach (self::COUNTRIES as $COUNTRY) {
            $country = new Country();
            $country->setName($COUNTRY['name']);
            $country->setFullName($COUNTRY['full_name']);
            $country->setCode($COUNTRY['code']);

            $this->setReference($COUNTRY['reference'], $country);

            $manager->persist($country);
        }

        $manager->flush();
    }
}
