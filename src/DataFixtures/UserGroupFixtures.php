<?php

namespace App\DataFixtures;

use App\Entity\UserGroup;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class UserGroupFixtures extends Fixture implements DependentFixtureInterface
{
    static public array $groups = [
        [
            "reference" => "group_administrators_organization_1",
            "name" => "Администраторы",
            "reference_organization" => "organization_1",
        ],
        [
            "reference" => "group_users_organization_1",
            "name" => "Операторы",
            "reference_organization" => "organization_1",
        ],
        [
            "reference" => "group_leaders_organization_1",
            "name" => "Руководители",
            "reference_organization" => "organization_1",
        ],

        [
            "reference" => "group_administrators_organization_2",
            "name" => "Администраторы",
            "reference_organization" => "organization_2",
        ],
        [
            "reference" => "group_users_organization_2",
            "name" => "Операторы",
            "reference_organization" => "organization_2",
        ],
        [
            "reference" => "group_leaders_organization_2",
            "name" => "Руководители",
            "reference_organization" => "organization_2",
        ]
    ];

    /**
     * @param ObjectManager $manager
     */
    public function load(ObjectManager $manager)
    {
        foreach (self::$groups as $group_item) {
            $group = new UserGroup();
            $group->setName($group_item["name"]);

            $group->setOrganization($this->getReference($group_item["reference_organization"]));

            $this->setReference($group_item["reference"], $group);
            $manager->persist($group);
        }
        $manager->flush();
    }

    public function getDependencies()
    {
        return [
            OrganizationFixtures::class
        ];
    }
}
