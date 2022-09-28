<?php

namespace App\DataFixtures;

use App\Classes\Faker;
use App\DBAL\TaskType;
use App\Entity;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class TaskFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager)
    {
        for ($index = 0; $index < 50; ++$index) {
            $task = new Entity\Task(
                owner: $this->getReference('uuid:84b09416-a88a-11ec-ac94-0242ac1e0002'),
                author: $this->getReference('uuid:84b09416-a88a-11ec-ac94-0242ac1e0002')
            );

            $task->setType(TaskType::TASK);
            $task->setDescription(Faker::instance()->text());
            $task->setPlannedFor(Faker::instance()->dateTimeInInterval('+1 days', '+60 days'));
            $task->setContact($this->getReference("contact-reference-$index"));
            $task->setProject($this->getReference(ProjectFixtures::$PROJECT_REFERENCE));

            $manager->persist($task);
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
            ContactFixtures::class,
        ];
    }
}
