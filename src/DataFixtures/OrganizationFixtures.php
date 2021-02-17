<?php

namespace Src\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Src\Entity\Organization;

/**
 * Class OrganizationFixtures
 *
 * @package Src\DataFixtures
 */
class OrganizationFixtures extends Fixture
{


    /**
     * @param ObjectManager $manager
     */
    public function load(ObjectManager $manager)
    {
        $organization = new Organization();
        $organization->setName('ООО "Голосовые технологии"');
        $organization->setCity("Москва");

        $this->setReference("organization", $organization);

        $manager->persist($organization);
        $manager->flush();
    }
}
