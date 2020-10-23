<?php

namespace App\DataFixtures;

use App\Entity\UserRole;
use App\Security\Voter\ContactVoter;
use App\Security\Voter\UserVoter;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Class RoleFixtures
 * @package App\DataFixtures
 */
class RoleFixtures extends Fixture
{
    static public array $roles = [
        [
            "reference" => "role_1",
            "id" => "admin",
            "name" => "Администратор",
            "attributes" => [
                UserVoter::CREATE,
                UserVoter::UPDATE,
                UserVoter::DELETE,
                ContactVoter::CREATE,
                ContactVoter::READ,
                ContactVoter::UPDATE,
                ContactVoter::DELETE,
            ]
        ],
        [
            "reference" => "role_2",
            "id" => "leader_group",
            "name" => "Руководитель группы",
            "attributes" => [
            ]
        ],
        [
            "reference" => "role_3",
            "id" => "leader_cc",
            "name" => "Руководитель кц",
            "attributes" => [
                UserVoter::CREATE,
                UserVoter::READ,
                UserVoter::UPDATE,
                UserVoter::DELETE,
            ]
        ],
        [
            "reference" => "role_4",
            "id" => "operator",
            "name" => "Оператор",
            "attributes" => [
                ContactVoter::READ
            ]
        ]
    ];

    /**
     * @param ObjectManager $manager
     */
    public function load(ObjectManager $manager)
    {
        foreach (self::$roles as $role_item) {
            $role = new UserRole();
            $role->setId($role_item['id']);
            $role->setName($role_item['name']);
            $role->setAttributes($role_item['attributes']);

            $this->setReference($role_item['reference'], $role);

            $manager->persist($role);
        }
        $manager->flush();
    }
}
