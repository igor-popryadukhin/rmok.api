<?php

namespace App\DataFixtures;

use App\Entity\Organization;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class OrganizationFixtures extends Fixture
{
    public static string $ORGANIZATION_REFERENCE = 'ad7e704f-7a1a-42b3-b7c8-ed7842649cd6';

    public function load(ObjectManager $manager)
    {
        $organization = new Organization(name: 'ООО "Голосовые технологии"');
        $organization->setCity('Москва');

        $this->setReference(self::$ORGANIZATION_REFERENCE, $organization);

        $manager->persist($organization);
        $manager->flush();
    }
}
