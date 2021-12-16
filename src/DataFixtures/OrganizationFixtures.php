<?php

namespace App\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use App\Entity\Organization;

/**
 * Class OrganizationFixtures
 *
 * @package App\DataFixtures
 */
class OrganizationFixtures extends Fixture
{

    public static string $ORGANIZATION_REFERENCE = "organization_reference";

    /**
     * @param ObjectManager $manager
     */
    public function load(ObjectManager $manager)
    {
        $organization = new Organization();
        $organization->setName('ООО "Голосовые технологии"');
        $organization->setCity("Москва");

        $this->setReference(self::$ORGANIZATION_REFERENCE, $organization);

        $manager->persist($organization);
        $manager->flush();
    }
}
