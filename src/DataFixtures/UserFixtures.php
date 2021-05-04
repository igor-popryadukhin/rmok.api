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


    /**
     * @param ObjectManager $manager
     */
    public function load(ObjectManager $manager)
    {
        $superAdmin = new User();
        $superAdmin->setSuperAdmin(true);
        $superAdmin->setFirstName("Игорь");
        $superAdmin->setLastName("Попрядухин");

        $superAdmin->setLogin("admin");
        $superAdmin->setPassword(password_hash("admin", PASSWORD_BCRYPT));

        $superAdmin->setRole($this->getReference("role_administrator"));
        $superAdmin->setOrganization($this->getReference("organization"));

        $manager->persist($superAdmin);
        $manager->flush();
    }


    public function getDependencies()
    {
        return [
            OrganizationFixtures::class,
            RoleFixtures::class
        ];
    }
}
