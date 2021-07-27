<?php

namespace Src\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Src\DBAL\RoleUseType;
use Src\Entity\Permission;
use Src\Entity\UserRole;
use Src\Security\Voter\ContactVoter;
use Src\Security\Voter\ReportVoter;
use Src\Security\Voter\UserVoter;

/**
 * Class RoleFixtures
 *
 * @package Src\DataFixtures
 */
class RoleFixtures extends Fixture
{
    static public array $roles = [
        [
            "reference" => "role_administrator",
            "name" => "Администратор",
            "use" => RoleUseType::FOR_ADMINISTRATION,
            "permissions" => [
                UserVoter::CREATE,
                UserVoter::EDIT,
                UserVoter::DELETE,
                ContactVoter::CREATE,
                ContactVoter::VIEW,
                ContactVoter::EDIT,
                ContactVoter::DELETE,
                ReportVoter::CREATE,
                ReportVoter::VIEW_ANY_GROUP
            ]
        ],
        [
            "reference" => "role_team_leader",
            "name" => "Руководитель группы",
            "use" => RoleUseType::FOR_ADMINISTRATION,
            "permissions" => [
                ReportVoter::CREATE,
                ReportVoter::VIEW_ANY_GROUP
            ]
        ],
        [
            "reference" => "role_leader_cc",
            "name" => "Руководитель кц",
            "use" => RoleUseType::FOR_ADMINISTRATION,
            "permissions" => [
                UserVoter::CREATE,
                UserVoter::VIEW,
                UserVoter::EDIT,
                UserVoter::DELETE,
            ]
        ],
        [
            "reference" => "role_operator",
            "name" => "Оператор",
            "use" => RoleUseType::FOR_CALLS,
            "permissions" => [
                ContactVoter::VIEW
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
            // TODO: ROLE_FIX
            $role->setUse($role_item['use']);

            // TODO: ROLE_FIX
            foreach ($role_item['permissions'] as $permissions_name) {
                $role->getValue()->add(new Permission($permissions_name, $role));
            }

            $this->setReference($role_item['reference'], $role);

            $manager->persist($role);
        }
        $manager->flush();
    }
}
