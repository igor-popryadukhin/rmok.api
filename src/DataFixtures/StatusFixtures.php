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
class StatusFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager)
    {
        for ($i = 0; $i < 3; ++$i) {
            $statusGroup = new Entity\StatusGroup(
                name: Faker::instance()->text(8),
                color: Faker::instance()->rgbCssColor(),
                project: $this->getReference(ProjectFixtures::$PROJECT_REFERENCE)
            );

            $manager->persist($statusGroup);

            for ($j = 0; $j < 3; ++$j) {
                $manager->persist(new Entity\Status(
                    name: Faker::instance()->text(8),
                    group: $statusGroup
                ));
            }
        }

        $manager->flush();
    }

    /**
     * @return string[]
     */
    public function getDependencies(): array
    {
        return [
            ProjectFixtures::class,
        ];
    }
}
