<?php

namespace Src\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Src\Entity\StatusGroup;

/**
 * Class StatusGroupFixtures
 * @package Src\DataFixtures
 */
class StatusGroupFixtures extends Fixture implements DependentFixtureInterface
{
	static public array $groups = [
		[
			"reference" => "status_group_1",
			"name" => "Успешные",
			"reference_to_organization" => "organization_1"
		],
		[
			"reference" => "status_group_2",
			"name" => "Промежуточные",
			"reference_to_organization" => "organization_1"
		],
		[
			"reference" => "status_group_3",
			"name" => "Недозвон",
			"reference_to_organization" => "organization_1"
		],
		[
			"reference" => "status_group_4",
			"name" => "Неуспешные",
			"reference_to_organization" => "organization_1"
		]
	];

	/**
	 * @param ObjectManager $manager
	 */
	public function load(ObjectManager $manager)
	{

		foreach (self::$groups as $item) {
			$statusGroup = new StatusGroup();
			$statusGroup->setName($item["name"]);

			$statusGroup->setOrganization($this->getReference($item["reference_to_organization"]));

			$this->setReference($item['reference'], $statusGroup);

			$manager->persist($statusGroup);
		}
		$manager->flush();
	}

	public function getDependencies()
	{
		return [
			OrganizationFixtures::class
		];
	}
}
