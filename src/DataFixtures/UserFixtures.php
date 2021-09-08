<?php

namespace Src\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Src\Entity\User;

/**
 * Class UserFixtures
 *
 * @package Src\DataFixtures
 */
class UserFixtures extends Fixture implements DependentFixtureInterface
{

    const USERS = [
        [
            "reference" => "admin_reference",
            "first_name" => "Сергей",
            "last_name" => "Мельников",
            "middle_name" => "Даниилович",
            "login" => "admin",
            "password" => "admin",
        ]
    ];

    /**
     * @param ObjectManager $manager
     */
    public function load(ObjectManager $manager)
    {
        foreach (self::USERS as $USER) {
            $user = new User();
            $user->setFirstName($USER["first_name"]);
            $user->setLastName($USER["last_name"]);
            $user->setMiddleName($USER["middle_name"]);
            $user->setLogin($USER["login"]);
            $user->setPassword(password_hash($USER["password"], PASSWORD_BCRYPT));
            $user->setRole($this->getReference(RoleFixtures::$roles[0]["reference"]));
            $user->setOrganization($this->getReference(OrganizationFixtures::$ORGANIZATION_REFERENCE));

            $this->setReference($USER["reference"], $user);

            $manager->persist($user);
        }

        $manager->flush();
    }


    /**
     * @return string[]
     */
    public function getDependencies(): array
    {
        return [
            OrganizationFixtures::class,
            RoleFixtures::class
        ];
    }
}
