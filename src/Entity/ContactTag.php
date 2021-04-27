<?php

namespace Src\Entity;

use Src\Repository\ContactTagRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=ContactTagRepository::class)
 * @ORM\Table(name="contacts_tags")
 */
class ContactTag
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="bigint")
     */
    private int $id;

		/**
		 * Наименование тега
		 *
		 * @ORM\Column(type="string", length=255)
		 */
		private ?string $name;

		/**
		 * Цвет тега
		 *
		 * @ORM\Column(type="string", nullable=true, length=9)
		 */
		private ?string $color;

		/**
		 * @var Contact|null
		 * @ORM\ManyToOne(targetEntity="Contact", cascade={"persist"})
		 */
		private ?Contact $contact;

		/**
		 * Организация
		 *
		 * @var Organization|null
		 * @ORM\ManyToOne(targetEntity="Organization", fetch="LAZY")
		 */
		private ?Organization $organization;

		/**
		 * @return int|null
		 */
    public function getId(): ?int
    {
        return $this->id;
    }

		/**
		 * @return Contact|null
		 */
		public function getContact(): ?Contact
		{
				return $this->contact;
		}

		/**
		 * @param Contact|null $contact
		 */
		public function setContact(?Contact $contact): void
		{
				$this->contact = $contact;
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
		 * @return string|null
		 */
		public function getColor(): ?string
		{
				return $this->color;
		}

		/**
		 * @param string|null $color
		 */
		public function setColor(?string $color): void
		{
				$this->color = $color;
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
