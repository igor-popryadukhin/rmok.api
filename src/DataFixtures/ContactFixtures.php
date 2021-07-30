<?php

namespace Src\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Faker as Faker;
use Src\Entity as Entity;

/**
 * @class ContactFixtures
 */
class ContactFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager)
    {
        $faker = Faker\Factory::create("ru_RU");

        for ($i = 0; $i < 100; $i++) {
            $contact = new Entity\Contact();
            $contact->setFirstName($faker->firstName);
            $contact->setLastName($faker->lastName);
            $contact->setOrganization($this->getReference(OrganizationFixtures::$ORGANIZATION_REFERENCE));
            $contact->setProject();
        }

        // $product = new Product();
        // $manager->persist($product);

        $manager->flush();
    }

    /**
     * This method must return an array of fixtures classes
     * on which the implementing class depends on
     *
     * @psalm-return array<class-string<FixtureInterface>>
     */
    public function getDependencies()
    {
        return [
            ProjectFixtures::class
        ];
    }
}
