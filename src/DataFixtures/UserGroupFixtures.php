<?php

namespace App\DataFixtures;

use App\Entity\UserGroup;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class UserGroupFixtures extends Fixture
{
    static public array $groups = [
        [
            "reference" => "group_administrators",
            "name" => "Администраторы"
        ],
        [
            "reference" => "group_users",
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
            $group = new UserGroup();
            $group->setName($group_item["name"]);

            $this->setReference($group_item["reference"], $group);
            $manager->persist($group);
        }
        $manager->flush();
    }
}
