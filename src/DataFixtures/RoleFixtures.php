<?php

namespace Src\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Src\DBAL\RoleType;
use Src\Entity\UserRole;
use Src\Security\Voter\ContactVoter;
use Src\Security\Voter\UserVoter;

/**
 * Class RoleFixtures
 * @package Src\DataFixtures
 */
class RoleFixtures extends Fixture
{
    static public array $roles = [
        [
            "reference" => RoleType::R_ADMIN,
            "id" => RoleType::R_ADMIN,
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
            "reference" => RoleType::R_LEADER_GROUP,
            "id" => RoleType::R_LEADER_GROUP,
            "name" => "Руководитель группы",
            "attributes" => [
            ]
        ],
        [
            "reference" => RoleType::R_LEADER_CC,
            "id" => RoleType::R_LEADER_CC,
            "name" => "Руководитель кц",
            "attributes" => [
                UserVoter::CREATE,
                UserVoter::READ,
                UserVoter::UPDATE,
                UserVoter::DELETE,
            ]
        ],
        [
            "reference" => RoleType::R_OPERATOR,
            "id" => RoleType::R_OPERATOR,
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
