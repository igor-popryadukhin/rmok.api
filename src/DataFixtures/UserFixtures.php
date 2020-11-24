<?php

namespace Src\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Src\DBAL\RoleType;
use Src\Entity\User;
use Src\Entity\UserATEConfig;
use Src\Security\Voter\ContactVoter;
use Src\Security\Voter\UserVoter;

/**
 * Class UserFixtures
 * @package Src\DataFixtures
 */
class UserFixtures extends Fixture implements DependentFixtureInterface
{
    static public array $users = [
        // Administrator
        [
            "reference" => "user_1",
            "login" => "admin",
            "password" => "Q1d0Ks27x7Gl",
            "first_name" => "Игорь",
            "last_name" => "Попрядухин",
            "middle_name" => "Игоревич",
            "email" => "admin@rmok.ru",
            "phone_number" => "+79256041055",
            "attributes" => [
                UserVoter::CREATE,
                UserVoter::DELETE,
                ContactVoter::CREATE,
                ContactVoter::READ,
                ContactVoter::UPDATE,
                ContactVoter::DELETE,
            ],
            "ate_config" => [
                "server" => "callcenter1-carl.strukov.dev",
                "port" => 8089,
                "display_name" => "Admin",
                "login" => "1002",
                "password" => "4e22df493698986b6bd2fa10c466562d"
            ],
            "reference_group" => "group_administrators_organization_1",
            "reference_role" => RoleType::R_ADMIN,
            "reference_organization" => "organization_1",
        ],

        // Team leader
        [
            "reference" => "user_2",
            "login" => "oksana",
            "password" => "Q1d0Ks27x7Gl",
            "first_name" => "Оксана",
            "last_name" => "Князева",
            "middle_name" => "Николаевна",
            "email" => "oksana@rmok.ru",
            "phone_number" => "+79772965793",
            "attributes" => [],
            "ate_config" => [
                "server" => "callcenter1-carl.strukov.dev",
                "port" => 8089,
                "display_name" => "Operator",
                "login" => "1001",
                "password" => "4e22df493698986b6bd2fa10c466562d"
            ],
            "reference_group" => "group_administrators_organization_1",
            "reference_role" => RoleType::R_LEADER_GROUP,
            "reference_organization" => "organization_1",
        ],

        // Head of CC
        [
            "reference" => "user_3",
            "login" => "call-center-manager",
            "password" => "Q1d0Ks27x7Gl",
            "first_name" => "Михаил",
            "last_name" => "Попрядухин",
            "middle_name" => "Игоревич",
            "email" => "igor@rmok.ru",
            "phone_number" => "+79792905792",
            "attributes" => [],
            "ate_config" => [
                "server" => "callcenter1-carl.strukov.dev",
                "port" => 8089,
                "display_name" => "Operator",
                "login" => "1001",
                "password" => "4e22df493698986b6bd2fa10c466562d"
            ],
            "reference_group" => "group_leaders_organization_1",
            "reference_role" => RoleType::R_LEADER_CC,
            "reference_organization" => "organization_1",
        ],

        // Operator
        [
            "reference" => "user_4",
            "login" => "karina",
            "password" => "Q1d0Ks27x7Gl",
            "first_name" => "Карина",
            "last_name" => "Лукина",
            "middle_name" => "Александровна",
            "email" => "karina@rmok.ru",
            "phone_number" => "+79092975792",
            "attributes" => [],
            "ate_config" => [
                "server" => "callcenter1-carl.strukov.dev",
                "port" => 8089,
                "display_name" => "Operator",
                "login" => "1001",
                "password" => "4e22df493698986b6bd2fa10c466562d"
            ],
            "reference_group" => "group_leaders_organization_1",
            "reference_role" => RoleType::R_OPERATOR,
            "reference_organization" => "organization_1",
        ],
    ];

    /**
     * @param ObjectManager $manager
     */
    public function load(ObjectManager $manager)
    {
        foreach (self::$users as $user_item) {
            $user = new User();

            $user->setLogin($user_item["login"]);
            $user->setPassword(password_hash($user_item["password"], PASSWORD_BCRYPT));
            $user->setFirstName($user_item["first_name"]);
            $user->setLastName($user_item["last_name"]);
            $user->setMiddleName($user_item["middle_name"]);
            $user->setEmail($user_item["email"]);
            $user->setPhone($user_item["phone_number"]);
            $user->setAttributes($user_item["attributes"]);

            $user->setGroup($this->getReference($user_item["reference_group"]));
            $user->setRole($this->getReference($user_item["reference_role"]));
            $user->setOrganization($this->getReference($user_item["reference_organization"]));

            $ateConfig = new UserATEConfig();
            $ateConfig->setLogin($user_item["ate_config"]["login"]);
            $ateConfig->setPassword($user_item["ate_config"]["password"]);
            $ateConfig->setServer($user_item["ate_config"]["server"]);
            $ateConfig->setPort($user_item["ate_config"]["port"]);
            $ateConfig->setDisplayName($user_item["ate_config"]["display_name"]);
            $ateConfig->setUser($user);
            $manager->persist($ateConfig);

            $user->setAteConfig($ateConfig);

            $this->setReference($user_item["reference"], $user);

            $manager->persist($user);
        }
        $manager->flush();
    }

    /**
     * @inheritDoc
     */
    public function getDependencies()
    {
        return [
            UserGroupFixtures::class,
            RoleFixtures::class,
            OrganizationFixtures::class
        ];
    }
}
