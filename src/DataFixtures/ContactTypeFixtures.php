<?php

namespace App\DataFixtures;

use App\Entity\ContactType;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Class ContactTypeFixtures
 * @package App\DataFixtures
 */
class ContactTypeFixtures extends Fixture
{
    static public array $contacts = [
        "Мобильный",
        "Домашний",
        "Рабочий",
        "Основной",
        "Другой"
    ];
    /**
     * @param ObjectManager $manager
     */
    public function load(ObjectManager $manager)
    {
        foreach (self::$contacts as $item) {
            $type = new ContactType();
            $type->setId($item);

            $this->setReference($item, $type);

            $manager->persist($type);
        }

        $manager->flush();
    }
}
