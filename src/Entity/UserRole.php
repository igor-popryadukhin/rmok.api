<?php

namespace Src\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\PersistentCollection;
use Src\DBAL\RoleType;
use Src\Repository\UserRoleRepository;

/**
 * @ORM\Entity(repositoryClass=UserRoleRepository::class)
 * @ORM\Table(name="users_roles")
 */
class UserRole
{
		/**
		 * @ORM\Id
		 * @ORM\GeneratedValue
		 * @ORM\Column(type="integer")
		 */
		private ?int $id;

		/**
		 * @var string|null
		 * @ORM\Column(type="string")
		 */
		private ?string $name;

		/**
		 * @var ArrayCollection|PersistentCollection
		 * @ORM\OneToMany(targetEntity="Permission", mappedBy="role", cascade="ALL", fetch="EXTRA_LAZY")
		 */
		private $permissions;

		/**
		 * @var ArrayCollection|PersistentCollection
		 * @ORM\OneToMany(targetEntity="User", mappedBy="role", cascade="ALL", fetch="EXTRA_LAZY")
		 */
		private $users;

		/**
		 * @var string|null
		 * @ORM\Column(type="role_use")
		 */
		private ?string $use;

		/**
		 * UserRole constructor.
		 */
		public function __construct()
		{
				$this->users = new ArrayCollection();
				$this->permissions = new ArrayCollection();
		}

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
		 * @return array|null
		 */
		public function getPermissions()
		{
				return $this->permissions;
		}

		/**
		 * @param array|null $permissions
		 */
		public function setPermissions(ArrayCollection $permissions): void
		{
				$this->permissions = $permissions;
		}

		/**
		 * This is an assistant for determining belonging to certain minorities.
		 *
		 * Will return true if this is the operator
		 *
		 * @return bool
		 */
		public function isOperator(): bool
		{
				return $this->id == RoleType::R_OPERATOR;
		}

		/**
		 * This is an assistant for determining belonging to certain minorities.
		 *
		 * Will return true if this is the head of the group
		 *
		 * @return bool
		 */
		public function isTeamLeader(): bool
		{
				return $this->id == RoleType::R_TEAM_LEADER;
		}

		/**
		 * This is an assistant for determining belonging to certain minorities.
		 *
		 * Will return true if this is the head of the call center
		 *
		 * @return bool
		 */
		public function isLeaderCC(): bool
		{
				return $this->id == RoleType::R_LEADER_CC;
		}

		/**
		 * This is an assistant for determining belonging to certain minorities.
		 *
		 * Will return true if this is the administrator
		 *
		 * @return bool
		 */
		public function isAdmin(): bool
		{
				return $this->id == RoleType::R_ADMIN;
		}

		/**
		 * @return ArrayCollection|PersistentCollection
		 */
		public function getUsers()
		{
				return $this->users;
		}

		/**
		 * @param ArrayCollection|PersistentCollection $users
		 */
		public function setUsers($users): void
		{
				$this->users = $users;
		}

		/**
		 * @return string|null
		 */
		public function getUse(): ?string
		{
				return $this->use;
		}

		/**
		 * @param string|null $use
		 */
		public function setUse(?string $use): void
		{
				$this->use = $use;
		}

}
