<?php

namespace App\DataFixtures;

use App\Entity\HandbookPermission;
use App\Entity\Role;
use App\Security\Voter\ContactVoter;
use App\Security\Voter\UserManagementVoter;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Class RoleFixtures
 *
 * @package App\DataFixtures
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
            ]
        ],
        [
            "reference" => "role_team_leader_reference",
            "name" => "Руководитель группы",
            "permissions" => [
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
            $role = new Role();
            $role->setName($role_item['name']);


            foreach ($role_item['permissions'] as $permissions_name) {
                $role->getKey()->add(new HandbookPermission($permissions_name, $role));
            }

            $this->setReference($role_item['reference'], $role);

            $manager->persist($role);
        }
        $manager->flush();
    }
}
