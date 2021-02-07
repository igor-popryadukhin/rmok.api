<?php

namespace Src\Entity;

use DateTime;
use Doctrine\ORM\Mapping as ORM;
use Src\Repository\TaskRepository;

/**
 * @ORM\Entity(repositoryClass=TaskRepository::class)
 * @ORM\Table(name="tasks")
 */
class Task
{
		/**
		 * @ORM\Id
		 * @ORM\GeneratedValue
		 * @ORM\Column(type="integer")
		 */
		private ?int $id;

		/**
		 * @var string|null
		 * @ORM\Column(type="text", nullable=true)
		 */
		private ?string $description;

		/**
		 * @var string|null
		 * @ORM\Column(name="`type`", type="task_type")
		 */
		private ?string $type;

		/**
		 * @var DateTime|null
		 * @ORM\Column(type="datetime")
		 */
		private ?DateTime $planned_for;

		/**
		 * @var bool
		 * @ORM\Column(type="boolean")
		 */
		private bool $done = false;

		/**
		 * @var DateTime|null
		 * @ORM\Column(type="datetime")
		 */
		private ?DateTime $created_at;

		/**
		 * @var User|null
		 * @ORM\ManyToOne(targetEntity="User", fetch="EXTRA_LAZY")
		 */
		private ?User $user;

		/**
		 * @var User|null
		 * @ORM\ManyToOne(targetEntity="User", fetch="EXTRA_LAZY")
		 */
		private ?User $author;

		/**
		 * @var Organization|null
		 * @ORM\ManyToOne(targetEntity="Organization", fetch="EXTRA_LAZY")
		 */
		private ?Organization $organization = null;

		/**
		 * @var Contact|null
		 * @ORM\ManyToOne(targetEntity="Contact", fetch="EXTRA_LAZY")
		 * @ORM\JoinColumn(name="contact_id", columnDefinition="id", nullable=true, onDelete="SET NULL")
		 */
		private ?Contact $contact = null;

		/**
		 * Task constructor.
		 */
		public function __construct()
		{
				$this->created_at = new DateTime();
		}

		/**
		 * @return int|null
		 */
		public function getId(): ?int
		{
				return $this->id;
		}

		/**
		 * @return User|null
		 */
		public function getUser(): ?User
		{
				return $this->user;
		}

		/**
		 * @param User|null $user
		 */
		public function setUser(?User $user): void
		{
				$this->user = $user;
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

		/**
		 * @return string|null
		 */
		public function getType(): ?string
		{
				return $this->type;
		}

		/**
		 * @param string|null $type
		 */
		public function setType(?string $type): void
		{
				$this->type = $type;
		}

		/**
		 * @return string|null
		 */
		public function getDescription(): ?string
		{
				return $this->description;
		}

		/**
		 * @param string|null $description
		 */
		public function setDescription(?string $description): void
		{
				$this->description = $description;
		}

		/**
		 * @return DateTime|null
		 */
		public function getPlannedFor(): ?DateTime
		{
				return $this->planned_for;
		}

		/**
		 * @param DateTime|null $planned_for
		 */
		public function setPlannedFor(?DateTime $planned_for): void
		{
				$this->planned_for = $planned_for;
		}

		/**
		 * @return bool
		 */
		public function isDone(): bool
		{
				return $this->done;
		}

		/**
		 * @param bool $done
		 */
		public function setDone(bool $done): void
		{
				$this->done = $done;
		}

		/**
		 * @return User|null
		 */
		public function getAuthor(): ?User
		{
				return $this->author;
		}

		/**
		 * @param User|null $author
		 */
		public function setAuthor(?User $author): void
		{
				$this->author = $author;
		}

		/**
		 * @return DateTime|null
		 */
		public function getCreatedAt(): ?DateTime
		{
				return $this->created_at;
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
}
