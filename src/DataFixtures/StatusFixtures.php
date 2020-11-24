<?php

namespace Src\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Src\Entity\Status;

/**
 * Class StatusFixtures
 * @package Src\DataFixtures
 */
class StatusFixtures extends Fixture implements DependentFixtureInterface
{
	static public array $statuses = [
		[
			"reference" => "status_1",
			"name" => "Заказ/лид",
			"reference_to_status_group" => "status_group_1",
			"reference_to_organization" => "organization_1"
		],
		[
			"reference" => "status_2",
			"name" => "Отложенный спрос",
			"reference_to_status_group" => "status_group_1",
			"reference_to_organization" => "organization_1"
		],
		[
			"reference" => "status_3",
			"name" => "Не выявлен ЛПР",
			"reference_to_status_group" => "status_group_4",
			"reference_to_organization" => "organization_1"
		],
		[
			"reference" => "status_4",
			"name" => "Выявлен ЛПР",
			"reference_to_status_group" => "status_group_2",
			"reference_to_organization" => "organization_1"
		],
		[
			"reference" => "status_5",
			"name" => "Нет нужного результата (см. комментарий)",
			"reference_to_status_group" => "status_group_2",
			"reference_to_organization" => "organization_1"
		],
		[
			"reference" => "status_6",
			"name" => "Отказ",
			"reference_to_status_group" => "status_group_4",
			"reference_to_organization" => "organization_1"
		],
		[
			"reference" => "status_7",
			"name" => "Отложенный спрос",
			"reference_to_status_group" => "status_group_4",
			"reference_to_organization" => "organization_1"
		]
	];

	/**
	 * @param ObjectManager $manager
	 */
	public function load(ObjectManager $manager)
	{

		foreach (self::$statuses as $item) {
			$project = new Status();
			$project->setName($item["name"]);

			$project->setGroup($this->getReference($item["reference_to_status_group"]));

			$this->setReference($item['reference'], $project);

			$manager->persist($project);
		}
		$manager->flush();
	}

	public function getDependencies()
	{
		return [
			StatusGroupFixtures::class,
			OrganizationFixtures::class
		];
	}
}
