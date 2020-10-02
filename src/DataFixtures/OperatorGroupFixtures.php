<?php

namespace App\DataFixtures;

use App\Entity\OperatorGroup;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class OperatorGroupFixtures extends Fixture
{
    static public array $groups = [
        [
            "reference" => "group_administrators",
            "name" => "Администраторы"
        ],
        [
            "reference" => "group_operators",
            "name" => "Операторы"
        ],
        [
            "reference" => "group_leaders",
            "name" => "Руководители"
        ],
    ];

    /**
     * @param ObjectManager $manager
     */
    public function load(ObjectManager $manager)
    {
        foreach (self::$groups as $group_item) {
            $group = new OperatorGroup();
            $group->setName($group_item["name"]);

            $this->setReference($group_item["reference"], $group);
            $manager->persist($group);
        }
        $manager->flush();
    }
}
