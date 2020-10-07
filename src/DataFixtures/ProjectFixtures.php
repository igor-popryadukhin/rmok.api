<?php

namespace App\DataFixtures;

use App\Entity\Project;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Class ProjectFixtures
 * @package App\DataFixtures
 */
class ProjectFixtures extends Fixture implements DependentFixtureInterface
{
    static public array $projects = [
        [
            "reference" => "project_1",
            "name" => "Проект 1",
            "comment" => "Комментарий",
            "owner_reference" => "user_1"
        ]
    ];

    /**
     * @param ObjectManager $manager
     */
    public function load(ObjectManager $manager)
    {
        foreach (self::$projects as $item) {
            $project = new Project();
            $project->setName($item["name"]);
            $project->setComment($item["comment"]);
            $project->setOwner($this->getReference($item["owner_reference"]));

            $manager->persist($project);
        }
        $manager->flush();
    }

    public function getDependencies()
    {
        return [
            UserFixtures::class
        ];
    }
}
