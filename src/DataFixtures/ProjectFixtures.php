<?php

namespace App\DataFixtures;

use App\Entity as Entity;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 *
 */
class ProjectFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager)
    {
        $project = new Entity\Project("Халва активации", $this->getReference(OrganizationFixtures::$ORGANIZATION_REFERENCE));
        $project->setUsers(); // TODO: Users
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
            OrganizationFixtures::class,
            UserFixtures::class,
        ];
    }
}
