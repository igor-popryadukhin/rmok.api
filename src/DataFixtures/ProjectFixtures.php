<?php

namespace App\DataFixtures;

use App\Classes\Faker;
use App\Entity\Project;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ProjectFixtures extends Fixture implements DependentFixtureInterface
{
    public static string $PROJECT_REFERENCE = '28cf4342-9192-479c-9efc-db458d2a09f0';

    public function load(ObjectManager $manager)
    {
        $project = new Project(
            name: 'Тестовый проект',
            organization: $this->getReference(OrganizationFixtures::$ORGANIZATION_REFERENCE)
        );
        $project->setDescription(Faker::instance()->text());
        $project->setScenario(Faker::instance()->text(400));

        $this->setReference(self::$PROJECT_REFERENCE, $project);

        $manager->persist($project);
        $manager->flush();
    }

    /**
     * @return string[]
     */
    public function getDependencies(): array
    {
        return [
            OrganizationFixtures::class,
        ];
    }
}
