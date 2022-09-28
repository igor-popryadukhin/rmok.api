<?php

namespace App\Entity;

use App\DBAL\GenderType;
use App\DBAL\UserStatusType;
use App\Repository\UserRepository;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\PersistentCollection;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Table(name: 'users')]
#[ORM\Index(columns: ['first_name', 'last_name', 'middle_name', 'login'], flags: ['fulltext'])]
#[ORM\Entity(repositoryClass: UserRepository::class)]
#[UniqueEntity(fields: ['login'], message: 'The user with the specified login is already registered.', errorPath: 'login')]
#[UniqueEntity(fields: ['email'], message: 'The user with the specified email is already registered.', errorPath: 'email')]
#[UniqueEntity(fields: ['phone'], message: 'The user with the specified number is already registered.', errorPath: 'phone')]
class User implements UserInterface, PasswordAuthenticatedUserInterface, OrganizationFilterableInterface, UserIsDeletedFilterableInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    #[ORM\Column(type: 'uuid', unique: true)]
    private ?UuidInterface $uuid;

    #[Assert\NotBlank]
    #[ORM\Column(type: 'string', unique: true)]
    private ?string $login = null;

    #[ORM\Column(type: 'string')]
    private ?string $password = null;

    #[ORM\Column(type: 'string', unique: true, nullable: true)]
    private ?string $email = null;

    #[ORM\Column(type: 'string', length: 50, unique: true, nullable: true)]
    private ?string $phone = null;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $first_name = null;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $last_name = null;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $middle_name = null;

    #[ORM\Column(type: 'gender', nullable: true, options: ['default' => 0])]
    private ?string $gender = GenderType::INDETERMINATE;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $userpic;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $refresh_token;

    #[ORM\Column(type: 'datetime')]
    private DateTime $created_at;

    #[ORM\ManyToMany(targetEntity: 'UserGroup', mappedBy: 'users', fetch: 'EXTRA_LAZY')]
    private ArrayCollection|PersistentCollection $groups;

    #[ORM\OneToOne(mappedBy: 'user', targetEntity: 'UserPBXConfig', cascade: ['ALL'], fetch: 'LAZY')]
    private ?UserPBXConfig $pbx_config = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private array $roles = [];

    #[ORM\Cache('READ_ONLY')]
    #[ORM\ManyToOne(targetEntity: 'Organization', fetch: 'EAGER')]
    private ?Organization $organization = null;

    #[ORM\JoinTable(name: 'users_to_projects')]
    #[ORM\ManyToMany(targetEntity: 'Project', inversedBy: 'members', fetch: 'EAGER')]
    private PersistentCollection|ArrayCollection $projects;

    /**
     * Текущий проект пользователя.
     */
    #[ORM\ManyToOne(targetEntity: 'Project', fetch: 'EAGER')]
    private ?Project $project = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?DateTime $locked_at;

    #[ORM\Column(type: 'user_status')]
    private ?string $status = UserStatusType::AWAY;

    /**
     * @var ArrayCollection|PersistentCollection
     */
    #[ORM\OneToMany(mappedBy: 'owner', targetEntity: 'Contact', cascade: ['persist'], fetch: 'EXTRA_LAZY')]
    private $contacts;

    /**
     * @var ArrayCollection|PersistentCollection
     */
    #[ORM\OneToMany(mappedBy: 'owner', targetEntity: 'Task', cascade: ['persist'], fetch: 'EXTRA_LAZY', orphanRemoval: true)]
    private $tasks;

    /**
     * Количество контактов
     * Это значение статическое, нет магии, заполни его!!!
     */
    #[ORM\Column(type: 'integer', nullable: true, options: ['default' => 0])]
    private int $contacts_count = 0;

    #[ORM\Column(type: 'boolean')]
    private ?bool $super_admin = false;

    /**
     * Время удаления пользователя, одновременно и флаг - удалён или нет
     * Фактического удаления не должно происходить!
     */
    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?DateTime $deleted_at;

    /**
     * Временная зона пользователя.
     */
    #[ORM\ManyToOne(targetEntity: 'TimeZone')]
    #[ORM\Cache('NONSTRICT_READ_WRITE')]
    private ?TimeZone $timezone = null;

    /**
     * Время входа пользователя.
     */
    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?DateTime $last_login;

    /**
     * Дата Время последнего действия.
     */
    #[ORM\Column(type: 'datetime', nullable: true)]
    private DateTime|null $last_activity_at = null;

    /**
     * Дата время последнего совершенного вызова.
     */
    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?DateTime $last_call_at;

    /**
     * Состояние звонилки пользователя.
     */
    #[ORM\Column(type: 'dialer_state', nullable: true, options: ['default' => 0])]
    private ?string $dialer_state = 'unavailable';

    /**
     * Пользователь занят.
     */
    #[ORM\Column(type: 'boolean', nullable: true, options: ['default' => 0])]
    private bool $busy = false;

    /**
     * Состояние пользователя онлайн/офлайн.
     */
    #[ORM\Column(type: 'boolean', nullable: true, options: ['default' => 0])]
    private bool $online = false;

    #[ORM\Column(type: 'json', nullable: true)]
    private $schedule = [];

    /**
     * Страна пользователя.
     */
    #[ORM\ManyToOne(targetEntity: 'Country', cascade: ['persist'])]
    #[ORM\Cache('NONSTRICT_READ_WRITE')]
    private ?Country $country = null;

    /**
     * Список активных сессий пользователя.
     *
     * @var ArrayCollection|PersistentCollection
     */
    #[ORM\OneToMany(targetEntity: 'UserSession', mappedBy: 'user', cascade: ['persist'], fetch: 'EXTRA_LAZY')]
    private $sessions;

    /**
     * Активная сессия.
     */
    #[ORM\ManyToOne(targetEntity: 'UserSession', cascade: ['ALL'])]
    private null|UserSession $current_session = null;

    /**
     * User constructor.
     */
    public function __construct(Organization $organization)
    {
        $this->organization = $organization;
        $this->created_at = new DateTime();
        $this->contacts = new ArrayCollection();
        $this->tasks = new ArrayCollection();
        $this->sessions = new ArrayCollection();
        $this->projects = new ArrayCollection();
        $this->groups = new ArrayCollection();

        $this->uuid = Uuid::uuid4();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUuid(): UuidInterface
    {
        return $this->uuid;
    }

    public function getGroups(): ArrayCollection|PersistentCollection
    {
        return $this->groups;
    }

    public function getLogin(): ?string
    {
        return $this->login;
    }

    public function setLogin(?string $login): void
    {
        $this->login = $login;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(?string $password): void
    {
        $this->password = $password;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): void
    {
        $this->email = $email;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): void
    {
        $this->phone = $phone;
    }

    public function getFirstName(): ?string
    {
        return $this->first_name;
    }

    public function setFirstName(?string $first_name): void
    {
        $this->first_name = $first_name;
    }

    public function getLastName(): ?string
    {
        return $this->last_name;
    }

    public function setLastName(?string $last_name): void
    {
        $this->last_name = $last_name;
    }

    public function getMiddleName(): ?string
    {
        return $this->middle_name;
    }

    public function setMiddleName(?string $middle_name): void
    {
        $this->middle_name = $middle_name;
    }

    public function getUserpic(): ?string
    {
        return $this->userpic;
    }

    public function setUserpic(?string $userpic): void
    {
        $this->userpic = $userpic;
    }

    public function getRefreshToken(): ?string
    {
        return $this->refresh_token;
    }

    public function setRefreshToken(?string $refresh_token): void
    {
        $this->refresh_token = $refresh_token;
    }

    /**
     * @return DateTime|int|null
     */
    public function getCreatedAt(bool $unixtime = false)
    {
        if ($unixtime and $this->created_at instanceof DateTime) {
            return $this->created_at->getTimestamp();
        }

        return $this->created_at;
    }

    /**
     * @return DateTime|int|null
     */
    public function getLockedAt(bool $unixtime = false)
    {
        if ($unixtime and $this->locked_at instanceof DateTime) {
            return $this->locked_at->getTimestamp();
        }

        return $this->locked_at;
    }

    /**
     * @param DateTime $lockedAt
     */
    public function setLockedAt($lockedAt): void
    {
        $this->locked_at = $lockedAt;
    }

    /**
     * @return array|string[]
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_OPERATOR';

        return array_unique($roles);
    }

    public function getSalt()
    {
        // TODO: Implement getSalt() method.
    }

    public function getUsername(): ?string
    {
        return $this->login;
    }

    public function eraseCredentials()
    {
        // TODO: Implement eraseCredentials() method.
    }

    public function getPbxConfig(): ?UserPBXConfig
    {
        return $this->pbx_config;
    }

    public function setPbxConfig(UserPBXConfig $pbx_config): void
    {
        $this->pbx_config = $pbx_config;
    }

    public function getOrganization(): ?Organization
    {
        return $this->organization;
    }

    /**
     * @return ArrayCollection|PersistentCollection
     */
    public function getProjects()
    {
        return $this->projects;
    }

    /**
     * @param ArrayCollection|PersistentCollection $projects
     */
    public function setProjects($projects): void
    {
        $this->projects = $projects;
    }

    public function getProject(): ?Project
    {
        return $this->project;
    }

    public function setProject(?Project $project): void
    {
        $this->project = $project;

        if (!$this->projects->contains($project)) {
            $this->projects->add($project);
        }
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(?string $status): void
    {
        $this->status = $status;
    }

    /**
     * @return ArrayCollection|PersistentCollection
     */
    public function getContacts()
    {
        return $this->contacts;
    }

    /**
     * @param ArrayCollection|PersistentCollection $contacts
     */
    public function setContacts($contacts): void
    {
        $this->contacts = $contacts;
    }

    public function getContactsCount(): int
    {
        return $this->contacts_count;
    }

    public function setContactsCount(int $contacts_count): void
    {
        $this->contacts_count = $contacts_count;
    }

    /**
     * @return ArrayCollection|PersistentCollection
     */
    public function getTasks()
    {
        return $this->tasks;
    }

    /**
     * @param ArrayCollection|PersistentCollection $tasks
     */
    public function setTasks($tasks): void
    {
        $this->tasks = $tasks;
    }

    public function isSuperAdmin(): ?bool
    {
        return $this->super_admin;
    }

    /**
     * @param bool|null $super_admin
     */
    public function setSuperAdmin(bool $super_admin): void
    {
        $this->super_admin = $super_admin;
    }

    public function isDeletedAt(): bool
    {
        return $this->deleted_at instanceof DateTime;
    }

    /**
     * Удаление пользователя.
     * Фактически будет выставлена дата удаления.
     * Не забудь выполнить flush.
     */
    public function delete(): void
    {
        $this->setDeletedAt(new DateTime());
    }

    public function setDeletedAt(?DateTime $deleted_at): void
    {
        $this->deleted_at = $deleted_at;
    }

    public function getTimezone(): ?TimeZone
    {
        return $this->timezone;
    }

    public function setTimezone(?TimeZone $timezone): void
    {
        $this->timezone = $timezone;
    }

    /**
     * @return DateTime|int|null
     */
    public function getLastLogin(bool $unixtime = false)
    {
        if ($unixtime and $this->last_login instanceof DateTime) {
            return $this->last_login->getTimestamp();
        }

        return $this->last_login;
    }

    public function setLastLogin(?DateTime $last_login): void
    {
        $this->last_login = $last_login;
    }

    /**
     * @return mixed
     */
    public function getSchedule()
    {
        return $this->schedule;
    }

    /**
     * @param mixed $schedule
     */
    public function setSchedule($schedule): void
    {
        $this->schedule = $schedule;
    }

    public function getCountry(): ?Country
    {
        return $this->country;
    }

    public function setCountry(?Country $country): void
    {
        $this->country = $country;
    }

    public function setRoles(?array $roles): self
    {
        $this->roles = $roles;

        return $this;
    }

    public function getFullName(): ?string
    {
        $chunks = [];

        if (!empty($this->last_name)) {
            $chunks[] = $this->last_name;
        }

        if (!empty($this->first_name)) {
            $chunks[] = $this->first_name;
        }

        if (!empty($this->middle_name)) {
            $chunks[] = $this->middle_name;
        }

        $name = implode(' ', $chunks);

        if (!empty($name)) {
            return $name;
        }

        return 'Без имени';
    }

    public function getAbbreviation(): ?string
    {
        $chunks = [];

        if (!empty($this->last_name)) {
            $chunks[] = mb_substr($this->last_name, 0, 1) ?? '';
        }

        if (!empty($this->first_name)) {
            $chunks[] = mb_substr($this->first_name, 0, 1) ?? '';
        }

        $name = implode('', $chunks);

        if (!empty($name)) {
            return $name;
        }

        return '';
    }

    /**
     * @return string
     */
    public function __toString()
    {
        return self::class;
    }

    public function getLastActivityAt(): DateTime|null
    {
        return $this->last_activity_at;
    }

    public function setLastActivityAt(Datetime $last_activity_at): void
    {
        $this->last_activity_at = $last_activity_at;
    }

    public function getGender(): ?string
    {
        return $this->gender;
    }

    public function setGender(?string $gender): void
    {
        $this->gender = $gender;
    }

    public function getSessions(): ArrayCollection|PersistentCollection
    {
        return $this->sessions;
    }

    public function getCurrentSession(): ?UserSession
    {
        return $this->current_session;
    }

    public function setCurrentSession(?UserSession $current_session): void
    {
        $this->current_session = $current_session;
    }

    public function getLastCallAt(): ?DateTime
    {
        return $this->last_call_at;
    }

    public function setLastCallAt(?DateTime $last_call_at): void
    {
        $this->last_call_at = $last_call_at;
    }

    public function getDialerState(): ?string
    {
        return $this->dialer_state;
    }

    public function setDialerState(?string $dialer_state): void
    {
        $this->dialer_state = $dialer_state;
    }

    public function isBusy(): bool
    {
        return $this->busy;
    }

    public function setBusy(bool $busy): void
    {
        $this->busy = $busy;
    }

    public function isOnline(): bool
    {
        return $this->getLastActivityAt() > new DateTime('1 minutes ago');
    }

    public function getUserIdentifier(): string
    {
        return $this->uuid->toString();
    }
}
