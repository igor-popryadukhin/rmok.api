<?php

namespace Src\Entity;

use Doctrine\ORM\Mapping as ORM;
use Src\Repository\PermissionRepository;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @ORM\Entity(repositoryClass=PermissionRepository::class)
 * @ORM\Table(name="permissions")
 */
class Permission
{

		/**
		 * @var string|null
		 * @Assert\NotBlank
		 * @ORM\Id
		 * @ORM\Column(type="string", length=100)
		 */
		private ?string $name;

		/**
		 * @Assert\NotBlank
		 * @ORM\Id
		 * @ORM\ManyToOne (targetEntity="User", inversedBy="permissions", fetch="LAZY")
		 */
		private ?User $user;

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
}
