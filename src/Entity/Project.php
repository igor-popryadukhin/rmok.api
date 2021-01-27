<?php

namespace Src\Entity;

use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\PersistentCollection;
use Src\Repository\ProjectRepository;

/**
 * @ORM\Entity(repositoryClass=ProjectRepository::class)
 * @ORM\Table(name="projects")
 */
class Project
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="bigint")
     */
    private int $id;

    /**
     * @var string|null
     * @ORM\Column(type="string")
     */
    private ?string $name;

    /**
     * @var string|null
     * @ORM\Column(type="text", nullable=true)
     */
    private ?string $comment;

    /**
     * @var DateTime|null
     * @ORM\Column(type="datetime")
     */
    private ?DateTime $created_at;

    /**
     * @var ArrayCollection|PersistentCollection
     * @ORM\ManyToMany(targetEntity="User", inversedBy="projects", fetch="EXTRA_LAZY")
     * @ORM\JoinTable(name="projects_to_users",
     *     joinColumns={@ORM\JoinColumn(name="project_id", referencedColumnName="id", onDelete="CASCADE")},
     *     inverseJoinColumns={@ORM\JoinColumn(name="user_id", referencedColumnName="id", onDelete="CASCADE")}
     *  )
     */
    private $members;

		/**
		 * Пользователи находящиеся непосредственно в проекте
		 *
		 * @var ArrayCollection|PersistentCollection
		 * @ORM\OneToMany (targetEntity="User", mappedBy="project", fetch="EXTRA_LAZY")
		 */
		private $users;

    /**
     * @var Organization|null
     * @ORM\ManyToOne(targetEntity="Organization", inversedBy="projects", fetch="LAZY")
     */
    private ?Organization $organization = null;

	/**
	 * @var ArrayCollection|PersistentCollection
	 * @ORM\OneToMany (targetEntity="StatusGroup", mappedBy="project", cascade="ALL", fetch="LAZY")
	 */
	private $statuses;

	/**
     * Project constructor.
     */
    public function __construct()
    {
        $this->statuses = new ArrayCollection();
        $this->members = new ArrayCollection();
        $this->users = new ArrayCollection();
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
     * @return DateTime|null
     */
    public function getCreatedAt(): ?DateTime
    {
        return $this->created_at;
    }

    /**
     * @param DateTime|null $created_at
     */
    public function setCreatedAt(?DateTime $created_at): void
    {
        $this->created_at = $created_at;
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
    public function setName(string $name): void
    {
        $this->name = $name;
    }

    /**
     * @return string|null
     */
    public function getComment(): ?string
    {
        return $this->comment;
    }

    /**
     * @param string|null $comment
     */
    public function setComment(?string $comment): void
    {
        $this->comment = $comment;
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
     * @return ArrayCollection|PersistentCollection
     */
    public function getMembers()
    {
        return $this->members;
    }

    /**
     * @param ArrayCollection|PersistentCollection $members
     */
    public function setMembers($members): void
    {
        $this->members = $members;
    }

		/**
		 * @return ArrayCollection|PersistentCollection
		 */
		public function getStatuses()
		{
				return $this->statuses;
		}

		/**
		 * @param ArrayCollection|PersistentCollection $statuses
		 */
		public function setStatuses($statuses): void
		{
				$this->statuses = $statuses;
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
}
