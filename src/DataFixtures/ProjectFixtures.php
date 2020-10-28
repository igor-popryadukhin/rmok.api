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
            "owner_reference" => "user_2",
            "reference_organization" => "organization_1",
        ],
        [
            "reference" => "project_2",
            "name" => "Проект 2",
            "comment" => "Комментарий",
            "owner_reference" => "user_2",
            "reference_organization" => "organization_2",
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
