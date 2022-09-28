<?php

namespace App\Entity;

use App\Repository\ContactRepository;
use DateTime;
use DateTimeZone;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\PersistentCollection;

#[ORM\Table(name: 'contacts')]
#[ORM\Index(columns: ['first_name', 'last_name', 'middle_name'])]
#[ORM\Index(columns: ['created_at', 'last_call_at'])]
#[ORM\Index(columns: ['is_open'])]
#[ORM\Entity(repositoryClass: ContactRepository::class)]
class Contact implements OrganizationFilterableInterface, ContactDeletedFilterableInterface, ContactInProject, OwnerInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    private ?int $id = null;

    /**
     * Контактные данные.
     */
    #[ORM\OneToMany(targetEntity: 'ContactDetails', mappedBy: 'contact', orphanRemoval: true, cascade: ['ALL'], fetch: 'EXTRA_LAZY')]
    private ArrayCollection|PersistentCollection $contact_details;

    /**
     * Телефон по умолчанию.
     */
    #[ORM\ManyToOne(targetEntity: 'ContactDetails')]
    private ?ContactDetails $contact_details_default = null;

    /**
     * Канал для чата по умолчанию.
     */
    #[ORM\ManyToOne(targetEntity: 'ContactDetails')]
    private ?ContactDetails $default_chat_channel = null;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $first_name = null;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $last_name = null;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $middle_name = null;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $city = null;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $region = null;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $address = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $notes = null;

    #[ORM\OneToMany(targetEntity: 'ContactHistory', mappedBy: 'contact', fetch: 'EXTRA_LAZY')]
    private PersistentCollection|ArrayCollection $history;

    /**
     * Владелец контакта.
     */
    #[ORM\ManyToOne(targetEntity: 'User', inversedBy: 'contacts')]
    private ?User $owner;

    #[ORM\OneToMany(targetEntity: 'Task', mappedBy: 'contact', fetch: 'EXTRA_LAZY')]
    private PersistentCollection|ArrayCollection $tasks;

    /**
     * Количество открытых задач.
     */
    #[ORM\Column(type: 'smallint')]
    private int $tasks_pending_count = 0;

    #[ORM\ManyToOne(targetEntity: 'Project')]
    private ?Project $project = null;

    #[ORM\Column(type: 'datetime')]
    private DateTime $created_at;

    #[ORM\ManyToOne(targetEntity: 'Organization')]
    private ?Organization $organization;

    /**
     * True = означает, что контакт уже был использован.
     */
    #[ORM\Column(type: 'boolean', options: ['default' => 0])]
    private ?bool $used = false;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $externalId;

    /**
     * Дата и время последнего звонка
     * Не используется для EMail.
     */
    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?DateTime $last_call_at = null;

    /**
     * Время удаления контакта, одновременно и флаг - удалён контакт или нет
     * Контакт не удаляется тз базы а выставляется время удаления.
     */
    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?DateTime $deleted_at;

    /**
     * Последний установленный статус
     */
    #[ORM\ManyToOne(targetEntity: 'Status')]
    private ?Status $last_status = null;

    /**
     * Теги контактов.
     */
//    #[ORM\JoinTable(name: 'contacts_to_tags')]
//    #[ORM\JoinColumn(name: 'contact_id', referencedColumnName: 'id')]
//    #[ORM\InverseJoinColumn(name: 'tag_id', referencedColumnName: 'id')]
    #[ORM\OneToMany(targetEntity: ContactTag::class, mappedBy: 'contact', cascade: ['persist'])]
    private ArrayCollection|PersistentCollection $tags;

    /**
     * Временная зона.
     */
    #[ORM\ManyToOne(targetEntity: 'TimeZone')]
    private ?TimeZone $timezone = null;

    /**
     * Очередь.
     */
    #[ORM\OneToOne(targetEntity: 'ContactsQueue', mappedBy: 'contact', cascade: ['persist', 'remove'], fetch: 'EXTRA_LAZY')]
    private ?ContactsQueue $queue = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?DateTime $queue_last_computed = null;

    /**
     * Статус контакта. "Открытый" или "закрытый".
     */
    #[ORM\Column(type: 'boolean', nullable: true, options: ['default' => 1])]
    private bool $is_open = true;

//    #[ORM\Column(type: 'ts_vector', nullable: true)]
//    private $fts = null;

    public function __construct(User $owner)
    {
        $this->organization = $owner->getOrganization();
        $this->owner = $owner;

        $this->contact_details = new ArrayCollection();
        $this->history = new ArrayCollection();
        $this->tasks = new ArrayCollection();
        $this->tags = new ArrayCollection();
        $this->created_at = new DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    /**
     * Полное имя контакта.
     */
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

        return 'БЕЗ ИМЕНИ';
    }

    public function getCity(): ?string
    {
        return $this->city;
    }

    public function setCity(?string $city): void
    {
        $this->city = $city;
    }

    public function getRegion(): ?string
    {
        return $this->region;
    }

    public function setRegion(?string $region): void
    {
        $this->region = $region;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(?string $address): void
    {
        $this->address = $address;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): void
    {
        $this->notes = $notes;
    }

    public function getExternalId(): ?string
    {
        return $this->externalId;
    }

    /**
     * @param string|null $notes
     */
    public function setExternalId(?string $externalId): void
    {
        $this->externalId = $externalId;
    }

    /**
     * @return ArrayCollection|PersistentCollection
     */
    public function getHistory()
    {
        return $this->history;
    }

    public function getOwner(): ?User
    {
        return $this->owner;
    }

    public function setOwner(?User $owner): void
    {
        $this->owner = $owner;
    }

    public function getProject(): ?Project
    {
        return $this->project;
    }

    public function setProject(?Project $project): void
    {
        $this->project = $project;
    }

    /**
     * @return Organization|null
     */
    public function getOrganization()
    {
        return $this->organization;
    }

    public function setOrganization(?Organization $organization): void
    {
        $this->organization = $organization;
    }

    public function getCreatedAt(): DateTime
    {
        return $this->created_at;
    }

    public function setCreatedAt(DateTime $created_at): void
    {
        $this->created_at = $created_at;
    }

    public function getUsed(): ?bool
    {
        return $this->used;
    }

    public function setUsed(?bool $used): void
    {
        $this->used = $used;
    }

    public function getTasks(): ArrayCollection|PersistentCollection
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

    /**
     * @return DateTime|null
     */
    public function getLastCallAt()
    {
        return $this->last_call_at;
    }

    public function setLastCallAt(?DateTime $last_call_at): void
    {
        $this->last_call_at = $last_call_at;
    }

    /**
     * @return DateTime|int|null
     */
    public function getDeletedAt(bool $timestamp = false)
    {
        if ($timestamp and $this->deleted_at instanceof DateTime) {
            return $this->deleted_at->getTimestamp();
        }

        return $this->deleted_at;
    }

    public function setDeletedAt(?DateTime $deleted_at): void
    {
        $this->deleted_at = $deleted_at;
    }

    public function isDeleted(): bool
    {
        return is_null($this->deleted_at);
    }

    /**
     * Типо удаляем контакт
     * После выполнения, этого метода обязательно выполни flush
     * Теперь для Doctrine этот контакт не существует!
     */
    public function delete(): void
    {
        $this->setDeletedAt(new DateTime());
    }

    public function getLastStatus(): ?Status
    {
        return $this->last_status;
    }

    public function setLastStatus(?Status $last_status): void
    {
        $this->last_status = $last_status;
    }

    public function getTags(): ArrayCollection|PersistentCollection
    {
        return $this->tags;
    }

    /**
     * @return $this
     */
    public function addTags(ContactTag $tag): self
    {
        if (!$this->tags->contains($tag)) {
            $this->tags->add($tag);
        }

        return $this;
    }

    /**
     * @return $this
     */
    public function removeTags(ContactTag $tag): self
    {
        if ($this->tags->contains($tag)) {
            $this->tags->removeElement($tag);
        }

        return $this;
    }

    /**
     * @return ?TimeZone|null
     */
    public function getTimezone(): ?TimeZone
    {
        return $this->timezone;
    }

    /**
     * @param DateTimeZone $timezone
     */
    public function setTimezone(TimeZone $timezone)
    {
        $this->timezone = $timezone;
    }

    /**
     * @return string
     */
    public function __toString()
    {
        return self::class;
    }

    public function getTasksPendingCount(): int
    {
        return $this->tasks_pending_count;
    }

    public function setTasksPendingCount(int $tasks_pending_count): void
    {
        $this->tasks_pending_count = $tasks_pending_count;
    }

    public function getQueue(): ?ContactsQueue
    {
        return $this->queue;
    }

    public function setQueue(?ContactsQueue $queue): void
    {
        $this->queue = $queue;
    }

    public function getQueueLastComputed(): ?DateTime
    {
        return $this->queue_last_computed;
    }

    public function setQueueLastComputed(?DateTime $queue_last_computed): void
    {
        $this->queue_last_computed = $queue_last_computed;
    }

    public function getContactDetails(): ArrayCollection|PersistentCollection
    {
        return $this->contact_details;
    }

    public function getContactDetailsDefault(): ?ContactDetails
    {
        return $this->contact_details_default;
    }

    public function setContactDetailsDefault(?ContactDetails $contact_details_default): void
    {
        $this->contact_details_default = $contact_details_default;
    }

    public function getDefaultChatChannel(): ?ContactDetails
    {
        return $this->default_chat_channel;
    }

    public function setDefaultChatChannel(?ContactDetails $default_chat_channel): void
    {
        $this->default_chat_channel = $default_chat_channel;
    }

    public function isIsOpen(): bool
    {
        return $this->is_open;
    }

    public function setIsOpen(bool $is_open): void
    {
        $this->is_open = $is_open;
    }
}
