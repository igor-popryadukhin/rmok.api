<?php

namespace Src\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Src\Entity\Project;

/**
 * Class ProjectFixtures
 * @package Src\DataFixtures
 */
class ProjectFixtures extends Fixture implements DependentFixtureInterface
{
    static public array $projects = [
        [
            "reference" => "project_1",
            "name" => "Проект 1",
            "comment" => "Комментарий",
            "user_reference" => "user_2",
            "reference_organization" => "organization_1",
        ],
        [
            "reference" => "project_2",
            "name" => "Проект 2",
            "comment" => "Комментарий",
            "user_reference" => "user_4",
            "reference_organization" => "organization_1",
        ]
    ];

    /**
     * @param ObjectManager $manager
     */
    public function load(ObjectManager $manager)
    {
        $users = new ArrayCollection([
            $this->getReference("user_1"),
            $this->getReference("user_4")
        ]);
        foreach (self::$projects as $item) {
            $project = new Project();
            $project->setName($item["name"]);
            $project->setComment($item["comment"]);

            $project->setMembers($users);
            $project->setOrganization($this->getReference($item["reference_organization"]));

            $this->setReference($item['reference'], $project);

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
