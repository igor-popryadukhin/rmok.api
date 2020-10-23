<?php

namespace App\DataFixtures;

use App\Entity\Organization;
use App\Entity\OrganizationTag;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Class OrganizationFixtures
 * @package App\DataFixtures
 */
class OrganizationFixtures extends Fixture implements DependentFixtureInterface
{
    static public array $organizations = [
        [
            "reference" => "organization_1",
            "name" => "ООО ПРИМЕР ПРОЕКТ",
            "cpp" => "773101001",
            "inn" => "7731347089",
            "site" => null,
            "sphere_activity" => "Предоставление услуг в области добычи нефти и природного газа",
            "responsible" => "user_1",
            "tags" => [
                "Нефть",
                "Добыча",
                "Газ",
            ],
        ],
        [
            "reference" => "organization_2",
            "name" => "ИНДЕКС ИТ",
            "cpp" => "366201001",
            "inn" => "3664135498",
            "site" => null,
            "sphere_activity" => "Торговля оптовая прочей офисной техникой и оборудованием",
            "responsible" => "user_1",
            "tags" => [
                "Торговля",
                "Офисная техника"
            ],
        ]
    ];

    /**
     * @param ObjectManager $manager
     */
    public function load(ObjectManager $manager)
    {
        foreach (self::$organizations as $organization_item) {
            $organization = new Organization();
            $organization->setName($organization_item['name']);
            $organization->setCpp($organization_item['cpp']);
            $organization->setInn($organization_item['inn']);
            $organization->setSite($organization_item['site']);
            $organization->setSphereActivity($organization_item['sphere_activity']);
            $organization->setResponsible($this->getReference($organization_item['responsible']));

            foreach ($organization_item["tags"] as $tag_name) {
                $organizationTag = new OrganizationTag();
                $organizationTag->setName($tag_name);
                $organizationTag->setOrganization($organization);
                $organization->addTag($organizationTag);
                $manager->persist($organizationTag);
            }
            $manager->persist($organization);

            $this->setReference($organization_item['reference'], $organization);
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
