<?php

namespace Src\Entity;

use Doctrine\ORM\Mapping as ORM;
use Src\Repository\StatusRepository;

/**
 * @ORM\Entity(repositoryClass=StatusRepository::class)
 * @ORM\Table(name="statuses")
 */
class Status
{
	/**
	 * @ORM\Id
	 * @ORM\GeneratedValue
	 * @ORM\Column(type="integer")
	 */
	private ?int $id;

	/**
	 * @ORM\Column(type="string", length=100)
	 */
	private ?string $name;

	/**
	 * @var StatusGroup|null
	 * @ORM\ManyToOne(targetEntity="StatusGroup", inversedBy="statuses", fetch="EXTRA_LAZY")
	 */
	private ?StatusGroup $group = null;

	/**
	 * @return int|null
	 */
	public function getId(): ?int
	{
		return $this->id;
	}

	/**
	 * @return string|null
	 */
	public function getName(): ?string
	{
		return $this->name;
	}

	/**
	 * @param string|null $name
	 */
	public function setName(?string $name): void
	{
		$this->name = $name;
	}

	/**
	 * @return StatusGroup|null
	 */
	public function getGroup(): ?StatusGroup
	{
		return $this->group;
	}

	/**
	 * @param StatusGroup|null $group
	 */
	public function setGroup(?StatusGroup $group): void
	{
		$this->group = $group;
	}
}
