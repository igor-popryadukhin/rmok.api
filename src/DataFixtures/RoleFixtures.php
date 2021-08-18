<?php

namespace Src\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Src\Entity\Permission;
use Src\Entity\UserRole;
use Src\Security\Voter\ContactVoter;
use Src\Security\Voter\ReportVoter;
use Src\Security\Voter\UserManagementVoter;

/**
 * Class RoleFixtures
 *
 * @package Src\DataFixtures
 */
class RoleFixtures extends Fixture
{
    static public array $roles = [
        [
            "reference" => "role_administrator_reference",
            "name" => "Администратор",
            "permissions" => [
                UserManagementVoter::CREATE,
                UserManagementVoter::EDIT,
                UserManagementVoter::DELETE,
                ContactVoter::CREATE,
//                ContactVoter::VIEW,
//                ContactVoter::EDIT,
//                ContactVoter::DELETE,
                ReportVoter::CREATE,
                ReportVoter::VIEW_ANY_GROUP
            ]
        ],
        [
            "reference" => "role_team_leader_reference",
            "name" => "Руководитель группы",
            "permissions" => [
                ReportVoter::CREATE,
                ReportVoter::VIEW_ANY_GROUP
            ]
        ],
        [
            "reference" => "role_leader_cc_reference",
            "name" => "Руководитель кц",
            "permissions" => [
                UserManagementVoter::CREATE,
                UserManagementVoter::EDIT,
                UserManagementVoter::DELETE,
            ]
        ],
        [
            "reference" => "role_operator_reference",
            "name" => "Оператор",
            "permissions" => [
                //ContactVoter::VIEW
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
            $role->setName($role_item['name']);


            foreach ($role_item['permissions'] as $permissions_name) {
                $role->getValue()->add(new Permission($permissions_name, $role));
            }

            $this->setReference($role_item['reference'], $role);

            $manager->persist($role);
        }
        $manager->flush();
    }
}
