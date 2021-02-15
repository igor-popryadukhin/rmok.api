<?php

namespace Src\Entity;

use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;
use Src\DBAL\StatusActionType;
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
		 * @ORM\Column(type="json", nullable=true)
		 */
		private array $actions = [];

		/**
		 * @var StatusGroup|null
		 * @ORM\ManyToOne(targetEntity="StatusGroup", inversedBy="statuses", fetch="LAZY")
		 */
		private ?StatusGroup $group = null;

		/**
		 * @var Organization|null
		 * @ORM\ManyToOne(targetEntity="Organization", fetch="LAZY")
		 */
		private ?Organization $organization = null;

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

		/**
		 * @return string|null
		 */
		public function getActions()
		{
				return $this->actions;
		}

		/**
		 * @param string|null $actions
		 */
		public function setActions($actions): void
		{
				$this->actions = $actions;
		}

		/**
		 * @return Organization|null
		 */
		public function getOrganization(): ?Organization
		{
				return $this->organization;
		}

		/**
		 * @param Organization|null $organization
		 */
		public function setOrganization(?Organization $organization): void
		{
				$this->organization = $organization;
		}
}
