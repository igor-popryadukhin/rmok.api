<?php

namespace App\Entity;

use App\Repository\ContactRepository;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\PersistentCollection;

/**
 * @ORM\Entity(repositoryClass=ContactRepository::class)
 * @ORM\Table(name="contacts", indexes={
 *     @ORM\Index(columns={"first_name", "last_name", "middle_name"}, flags={"fulltext"}),
 *     @ORM\Index(columns={"created_at", "last_call_at"})
 *    })
 *
 */
class Contact implements
    OrganizationFilterableInterface,
    ContactDeletedFilterableInterface,
    ContactInProject,
    OwnerInterface
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="bigint")
     */
    private ?int $id;

    /**
     * @var ArrayCollection|PersistentCollection
     * @ORM\OneToMany(
     *     targetEntity="ContactPhone",
     *     mappedBy="contact",
     *     orphanRemoval=true,
     *     cascade={"ALL"},
     *     fetch="EXTRA_LAZY"
     * )
     */
    private $phones;

    /**
     * @var ContactPhone|null
     * @ORM\OneToOne(targetEntity="ContactPhone", fetch="EXTRA_LAZY")
     * @ORM\JoinColumn (name="default_phone_id", referencedColumnName="id", onDelete="SET NULL")
     */
    private ?ContactPhone $default_phone = null;

    /**
     * @var ArrayCollection|PersistentCollection
     * @ORM\OneToMany(targetEntity="ContactEmail", mappedBy="contact", cascade={"ALL"}, fetch="EXTRA_LAZY")
     */
    private $emails;

    /**
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $first_name = null;

    /**
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $last_name = null;

    /**
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $middle_name = null;

    /**
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $city = null;

    /**
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $region = null;

    /**
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $address = null;

    /**
     * @var string|null
     * @ORM\Column(type="text", nullable=true)
     */
    private ?string $notes = null;

    /**
     * @var ArrayCollection|PersistentCollection
     * @ORM\OneToMany(targetEntity="ContactHistory", mappedBy="contact", fetch="EXTRA_LAZY")
     */
    private $history;

    /**
     * Владелец контакта
     *
     * @var User|null
     * @ORM\ManyToOne(targetEntity="User", inversedBy="contacts", fetch="EAGER")
     * @ORM\Cache("NONSTRICT_READ_WRITE")
     */
    private ?User $owner;

    /**
     * @var ArrayCollection|PersistentCollection
     * @ORM\OneToMany(targetEntity="Task", mappedBy="contact", fetch="EXTRA_LAZY")
     */
    private $tasks;

    /**
     * Количество открытых задач.
     *
     * @ORM\Column(type="smallint")
     */
    private int $tasks_pending_count = 0;

    /**
     * @var Project|null
     * @ORM\ManyToOne(targetEntity="Project", fetch="EAGER")
     */
    private ?Project $project;

    /**
     * Сценарий.
     *
     * @var Scenario|null
     * @ORM\ManyToOne(targetEntity="Scenario")
     */
    private ?Scenario $scenario;

    /**
     * @var DateTime
     * @ORM\Column(type="datetime")
     */
    private DateTime $created_at;

    /**
     * @var Organization|null
     * @ORM\ManyToOne(targetEntity="Organization", fetch="LAZY")
     * @ORM\Cache("NONSTRICT_READ_WRITE")
     */
    private ?Organization $organization;

    /**
     * True = означает, что контакт уже был использован
     *
     * @ORM\Column(type="boolean", options={"default": 0})
     */
    private ?bool $used = false;


    /**
     * @var string|null
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $externalId;

    /**
     * Дата и время последнего звонка
     * Не используется для EMail
     *
     * @ORM\Column(type="datetime", nullable=true)
     */
    private ?DateTime $last_call_at = null;

    /**
     * Время удаления контакта, одновременно и флаг - удалён контакт или нет
     * Контакт не удаляется тз базы а выставляется время удаления
     *
     * @var DateTime|null
     * @ORM\Column(type="datetime", nullable=true)
     */
    private ?DateTime $deleted_at;

    /**
     * Последний установленный статус
     *
     * @var Status|null
     * @ORM\ManyToOne(targetEntity="Status", fetch="EAGER")
     */
    private ?Status $last_status = null;

    /**
     * Коллекция установленных последних статусов.
     *
     * @var ArrayCollection|PersistentCollection
     * @ORM\OneToMany (targetEntity="ContactLastStatus", mappedBy="contact")
     */
    private $last_statuses;

    /**
     * Теги контактов
     *
     * @var ArrayCollection|PersistentCollection
     * @ORM\ManyToMany(targetEntity="ContactTag", inversedBy="contact", cascade={"persist"})
     * @ORM\JoinTable(name="contacts_to_tags",
     *  joinColumns={@ORM\JoinColumn(name="contact_id", referencedColumnName="id")},
     *  inverseJoinColumns={@ORM\JoinColumn(name="tag_id", referencedColumnName="id")}
     *  )
     */
    private $tags;

    /**
     * Временная зона.
     *
     * @ORM\ManyToOne (targetEntity="TimeZone")
     */
    private ?TimeZone $timezone = null;

    /**
     * Очередь.
     *
     * @ORM\OneToOne (targetEntity="ContactsQueue", mappedBy="contact", cascade={"persist", "remove"})
     */
    private ?ContactsQueue $queue = null;

    /**
     *
     * @ORM\Column(type="datetime", nullable=true)
     */
    private ?DateTime $queue_last_computed = null;

    /**
     * Смещение часового пояса UTC+/-{tz_offset}, в часах.
     * Например при UTC+0300 $tz_offset = 3
     *          при UTC-1200 $tz_offset = -12
     *          и т.д.
     *
     * @ORM\Column(type="smallint", options={"default": 0})
     */
    private int $utc_offset = 0;

    /**
     * Мессенджеры
     *
     * @ORM\OneToMany(targetEntity=ContactMessenger::class, mappedBy="contact")
     */
    private ArrayCollection $contactMessengers;

    /**
     * Диалоги (Чаты)
     *
     * @ORM\OneToMany(targetEntity=Conversation::class, mappedBy="contact")
     */
    private ArrayCollection $conversations;

    /**
     * @param \App\Entity\Organization $organization
     * @param \App\Entity\User         $owner
     */
    public function __construct(
        Organization $organization,
        User         $owner
    )
    {
        $this->organization = $organization;
        $this->owner = $owner;

        $this->phones = new ArrayCollection();
        $this->emails = new ArrayCollection();
        $this->history = new ArrayCollection();
        $this->tasks = new ArrayCollection();
        $this->tags = new ArrayCollection();
        $this->last_statuses = new ArrayCollection();
        $this->created_at = new DateTime();
        $this->contactMessengers = new ArrayCollection();
        $this->conversations = new ArrayCollection();
    }

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return ArrayCollection|PersistentCollection
     */
    public function getPhones()
    {
        return $this->phones;
    }

    /**
     * @param ArrayCollection|PersistentCollection $phones
     */
    public function setPhones($phones): void
    {
        $this->phones = $phones;
    }

    /**
     * @return ArrayCollection|PersistentCollection
     */
    public function getEmails()
    {
        return $this->emails;
    }

    /**
     * @param ArrayCollection|PersistentCollection $emails
     */
    public function setEmails($emails): void
    {
        $this->emails = $emails;
    }

    /**
     * @return string|null
     */
    public function getFirstName(): ?string
    {
        return $this->first_name;
    }

    /**
     * @param string|null $first_name
     */
    public function setFirstName(?string $first_name): void
    {
        $this->first_name = $first_name;
    }

    /**
     * @return string|null
     */
    public function getLastName(): ?string
    {
        return $this->last_name;
    }

    /**
     * @param string|null $last_name
     */
    public function setLastName(?string $last_name): void
    {
        $this->last_name = $last_name;
    }

    /**
     * @return string|null
     */
    public function getMiddleName(): ?string
    {
        return $this->middle_name;
    }

    /**
     * @param string|null $middle_name
     */
    public function setMiddleName(?string $middle_name): void
    {
        $this->middle_name = $middle_name;
    }

    /**
     * Полное имя контакта.
     *
     * @return string|null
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

        $name = implode(" ", $chunks);

        if (!empty($name)) {
            return $name;
        }


        if ($this->default_phone instanceof ContactPhone) {
            return $this->default_phone->getInternational();
        }

        $phoneFirst = $this->getPhones()->first();
        if ($phoneFirst instanceof ContactPhone) {
            return $phoneFirst->getInternational();
        }

        return "Без имени";
    }

    /**
     * @return string|null
     */
    public function getCity(): ?string
    {
        return $this->city;
    }

    /**
     * @param string|null $city
     */
    public function setCity(?string $city): void
    {
        $this->city = $city;
    }

    /**
     * @return string|null
     */
    public function getRegion(): ?string
    {
        return $this->region;
    }

    /**
     * @param string|null $region
     */
    public function setRegion(?string $region): void
    {
        $this->region = $region;
    }

    /**
     * @return string|null
     */
    public function getAddress(): ?string
    {
        return $this->address;
    }

    /**
     * @param string|null $address
     */
    public function setAddress(?string $address): void
    {
        $this->address = $address;
    }

    /**
     * @return string|null
     */
    public function getNotes(): ?string
    {
        return $this->notes;
    }

    /**
     * @param string|null $notes
     */
    public function setNotes(?string $notes): void
    {
        $this->notes = $notes;
    }

    /**
     * @return string|null
     */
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
     * @return \Doctrine\Common\Collections\ArrayCollection|\Doctrine\ORM\PersistentCollection
     */
    public function getHistory()
    {
        return $this->history;
    }

    /**
     * @return User|null
     */
    public function getOwner(): ?User
    {
        return $this->owner;
    }

    /**
     * @param User|null $owner
     */
    public function setOwner(?User $owner): void
    {
        $this->owner = $owner;
    }

    /**
     * @return Project|null
     */
    public function getProject(): ?Project
    {
        return $this->project;
    }

    /**
     * @param Project|null $project
     */
    public function setProject(?Project $project): void
    {
        $this->project = $project;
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
     * @return ContactPhone|null
     */
    public function getDefaultPhone()
    {
        return $this->default_phone;
    }

    /**
     * @param ContactPhone|null $default_phone
     */
    public function setDefaultPhone(?ContactPhone $default_phone): void
    {
        $this->default_phone = $default_phone;
    }

    /**
     * @return DateTime
     */
    public function getCreatedAt(): DateTime
    {
        return $this->created_at;
    }

    /**
     * @param DateTime $created_at
     */
    public function setCreatedAt(DateTime $created_at): void
    {
        $this->created_at = $created_at;
    }

    /**
     * @return bool|null
     */
    public function getUsed(): ?bool
    {
        return $this->used;
    }

    /**
     * @param bool|null $used
     */
    public function setUsed(?bool $used): void
    {
        $this->used = $used;
    }

    /**
     * @return ArrayCollection|PersistentCollection
     */
    public function getTasks(bool $only_project = false)
    {
        if ($only_project) {
            /*
                Данная опция позволит получать задачи только текущего проекта.
            */
            $criteria = Criteria::create();
            $criteria
                ->andWhere(Criteria::expr()->eq("project", $this->project))
                ->orderBy([
                    "created_at" => "ASC"
                ]);

            return $this->tasks->matching($criteria);
        }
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

    /**
     * @param DateTime|null $last_call_at
     */
    public function setLastCallAt(?DateTime $last_call_at): void
    {
        $this->last_call_at = $last_call_at;
    }

    /**
     * @return DateTime|integer|null
     */
    public function getDeletedAt(bool $timestamp = false)
    {
        if ($timestamp and $this->deleted_at instanceof DateTime) {
            return $this->deleted_at->getTimestamp();
        }
        return $this->deleted_at;
    }

    /**
     * @param DateTime|null $deleted_at
     */
    public function setDeletedAt(?DateTime $deleted_at): void
    {
        $this->deleted_at = $deleted_at;
    }

    /**
     * @return bool
     */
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

    /**
     * @return Status|null
     */
    public function getLastStatus(): ?Status
    {
        return $this->last_status;
    }

    /**
     * @param Status|null $last_status
     */
    public function setLastStatus(?Status $last_status): void
    {
        $this->last_status = $last_status;
    }

    /**
     * @return ArrayCollection|PersistentCollection
     */
    public function getTags()
    {
        return $this->tags;
    }

    /**
     * @param ArrayCollection $tags
     *
     * @return void
     */
    public function setTags(ArrayCollection $tags)
    {
        $this->tags = $tags;
    }

    /**
     * @param ContactTag $tag
     *
     * @return $this
     */
    public function addTags(ContactTag $tag): self
    {
        if (!$this->tags->contains($tag)) {
            $this->tags[] = $tag;
        }

        return $this;
    }

    /**
     * @param ContactTag $tag
     *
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
     * @return ?\App\Entity\TimeZone|null
     */
    public function getTimezone(): ?TimeZone
    {
        return $this->timezone;
    }

    /**
     * @param \DateTimeZone $timezone
     *
     */
    public function setTimezone(TimeZone $timezone)
    {
        $this->timezone = $timezone;
    }

    /**
     * @return ArrayCollection|PersistentCollection
     */
    public function getLastStatuses()
    {
        return $this->last_statuses;
    }

    /**
     * Проверяет, содержится ли запись в коллекции.
     *
     * @param ContactLastStatus $contactLastStatus
     *
     * @return bool
     */
    public function containsLastStatuses(ContactLastStatus $contactLastStatus): bool
    {
        $compareEntityKey = function ($entity1, $entity2) {
            return $entity1->getId() == $entity2->getId();
        };

        $predicate = function ($index, ContactLastStatus $element) use ($contactLastStatus, $compareEntityKey) {
            return
                $compareEntityKey($element->getContact(), $contactLastStatus->getContact()) and
                $compareEntityKey($element->getProject(), $contactLastStatus->getProject()) and
                $compareEntityKey($element->getOwner(), $contactLastStatus->getOwner());
        };

        return $this->getLastStatuses()->exists($predicate);
    }

    /**
     * Возвращает объект класса ContactLastStatus если таковой имеется.
     *
     * @return ContactLastStatus|null
     */
    public function getOwnLastStatus()
    {
        $criteria = Criteria::create()
            ->andWhere(Criteria::expr()->eq("contact", $this))
            ->andWhere(Criteria::expr()->eq("owner", $this->getOwner()))
            ->andWhere(Criteria::expr()->eq("project", $this->getProject()));

        return $this->getLastStatuses()->matching($criteria)->first();
    }

    /**
     * @return string
     */
    public function __toString()
    {
        return self::class;
    }

    /**
     * @return int
     */
    public function getTasksPendingCount(): int
    {
        return $this->tasks_pending_count;
    }

    /**
     * @param int $tasks_pending_count
     */
    public function setTasksPendingCount(int $tasks_pending_count): void
    {
        $this->tasks_pending_count = $tasks_pending_count;
    }
    /**
     * @return \App\Entity\ContactsQueue|null
     */
    public function getQueue(): ?ContactsQueue
    {
        return $this->queue;
    }

    /**
     * @param \App\Entity\ContactsQueue|null $queue
     */
    public function setQueue(?ContactsQueue $queue): void
    {
        $this->queue = $queue;
    }

    /**
     * @return \DateTime|null
     */
    public function getQueueLastComputed(): ?DateTime
    {
        return $this->queue_last_computed;
    }

    /**
     * @param \DateTime|null $queue_last_computed
     */
    public function setQueueLastComputed(?DateTime $queue_last_computed): void
    {
        $this->queue_last_computed = $queue_last_computed;
    }

    /**
     * @return int
     */
    public function getUtcOffset(): ?int
    {
        return $this->utc_offset;
    }

    /**
     * @param int $utc_offset
     */
    public function setUtcOffset(int $utc_offset): void
    {
        $this->utc_offset = $utc_offset;
    }

    /**
     * @return \App\Entity\Scenario|null
     */
    public function getScenario(): ?Scenario
    {
        return $this->scenario;
    }

    /**
     * @param \App\Entity\Scenario|null $scenario
     */
    public function setScenario(?Scenario $scenario): void
    {
        $this->scenario = $scenario;
    }

    /**
     * @return Collection
     */
    public function getContactMessengers(): Collection
    {
        return $this->contactMessengers;
    }

    /**
     * @param ContactMessenger $contactMessenger
     */
    public function addContactMessenger(ContactMessenger $contactMessenger): void
    {
        if (!$this->contactMessengers->contains($contactMessenger)) {
            $this->contactMessengers[] = $contactMessenger;
            $contactMessenger->setContact($this);
        }
    }

    /**
     * @param ContactMessenger $contactMessenger
     */
    public function removeContactMessenger(ContactMessenger $contactMessenger): void
    {
        if ($this->contactMessengers->removeElement($contactMessenger)) {
            // set the owning side to null (unless already changed)
            if ($contactMessenger->getContact() === $this) {
                $contactMessenger->setContact(null);
            }
        }
    }

    /**
     * @return Collection
     */
    public function getConversations(): Collection
    {
        return $this->conversations;
    }

    /**
     * @param Conversation $conversation
     */
    public function addConversation(Conversation $conversation): void
    {
        if (!$this->conversations->contains($conversation)) {
            $this->conversations[] = $conversation;
            $conversation->setContact($this);
        }

    }

    /**
     * @param Conversation $conversation
     */
    public function removeConversation(Conversation $conversation): void
    {
        if ($this->conversations->removeElement($conversation)) {
            // set the owning side to null (unless already changed)
            if ($conversation->getContact() === $this) {
                $conversation->setContact(null);
            }
        }
    }
}
