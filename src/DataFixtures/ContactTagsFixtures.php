<?php

namespace App\DataFixtures;

use App\Classes\Faker;
use App\Entity;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ContactTagsFixtures extends Fixture implements DependentFixtureInterface
{
    public static array $tags = [];

    public function load(ObjectManager $manager)
    {
        for ($index = 0; $index < 10; ++$index) {
            $contactTag = new Entity\ContactTag(
                name: Faker::instance()->text(8),
                color: Faker::instance()->rgbCssColor(),
                organization: $this->getReference(OrganizationFixtures::$ORGANIZATION_REFERENCE)
            );

            $this->setReference("9304395a-765d-40ce-8464-43b4ccdaa5b6:$index", $contactTag);

            $manager->persist($contactTag);
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            OrganizationFixtures::class,
        ];
    }
}
