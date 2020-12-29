<?php

namespace Src\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\PersistentCollection;
use Src\Repository\OrganizationRepository;

/**
 * @ORM\Entity(repositoryClass=OrganizationRepository::class)
 * @ORM\Table(name="organizations")
 */
class Organization
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private int $id;

    /**
     * @ORM\Column(type="string", length=255)
     */
    private ?string $name;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private ?string $site;

    /**
     * Сфера деятельности
     * @ORM\Column(type="text", nullable=true)
     */
    private ?string $sphere_activity;

    /**
     * ИНН
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private ?string $inn;

    /**
     * КПП
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private ?string $cpp;

    /**
     * @var ArrayCollection|PersistentCollection
     * @ORM\ManyToMany(targetEntity="OrganizationTag")
     * @ORM\JoinTable(name="organizations_to_tags",
     *     joinColumns={@ORM\JoinColumn(name="organization_id", referencedColumnName="id")},
     *     inverseJoinColumns={@ORM\JoinColumn(name="tag_id", referencedColumnName="id")}
     *  )
     */
    private $tags;

    /**
     * @var ArrayCollection|PersistentCollection
     * @ORM\OneToMany(targetEntity="OrganizationPhone", mappedBy="organization", cascade={"ALL"}, fetch="EAGER")
     */
    private $phones;

    /**
     * @var ArrayCollection|PersistentCollection
     * @ORM\OneToMany(targetEntity="OrganizationEmail", mappedBy="organization", cascade={"ALL"}, fetch="EAGER")
     */
    private $emails;

    /**
     * @var User|null
     * @ORM\ManyToOne(targetEntity="User", fetch="EXTRA_LAZY")
     */
    private ?User $responsible;

    /**
     * @ORM\Column(type="string", length=255)
     */
    private ?string $webHookFirst;


    /**
     * Organization constructor.
     */
    public function __construct()
    {
        $this->tags = new ArrayCollection();
        $this->phones = new ArrayCollection();
        $this->emails = new ArrayCollection();
    }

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
     * @return string|null
     */
    public function getWebHookFirst(): ?string
    {
        return $this->webHookFirst;
    }

    /**
     * @param string|null $name
     */
    public function setWebHookFirst(?string $webHookFirst): void
    {
        $this->webHookFirst = $webHookFirst;
    }

    /**
     * @return string|null
     */
    public function getSphereActivity(): ?string
    {
        return $this->sphere_activity;
    }

    /**
     * @param string|null $sphere_activity
     */
    public function setSphereActivity(?string $sphere_activity): void
    {
        $this->sphere_activity = $sphere_activity;
    }

    /**
     * @return string|null
     */
    public function getInn(): ?string
    {
        return $this->inn;
    }

    /**
     * @param string|null $inn
     */
    public function setInn(?string $inn): void
    {
        $this->inn = $inn;
    }

    /**
     * @return string|null
     */
    public function getCpp(): ?string
    {
        return $this->cpp;
    }

    /**
     * @param string|null $cpp
     */
    public function setCpp(?string $cpp): void
    {
        $this->cpp = $cpp;
    }

    /**
     * @return string|null
     */
    public function getSite(): ?string
    {
        return $this->site;
    }

    /**
     * @param string|null $site
     */
    public function setSite(?string $site): void
    {
        $this->site = $site;
    }

    /**
     * @return ArrayCollection|PersistentCollection
     */
    public function getTags()
    {
        return $this->tags;
    }

    /**
     * @param OrganizationTag $tag
     * @return void
     */
    public function addTag(OrganizationTag $tag)
    {
        if (!$this->tags->contains($tag)) {
            $this->tags->add($tag);
        }
    }

    /**
     * @return User|null
     */
    public function getResponsible(): ?User
    {
        return $this->responsible;
    }

    /**
     * @param User|null $responsible
     */
    public function setResponsible(?User $responsible): void
    {
        $this->responsible = $responsible;
    }

    /**
     * @return ArrayCollection|PersistentCollection
     */
    public function getEmails()
    {
        return $this->emails;
    }

    /**
     * @param OrganizationEmail $email
     */
    public function addEmail(OrganizationEmail $email)
    {
        if (!$this->emails->contains($email)) {
            $this->emails->add($email);
        }
    }


    /**
     * @param OrganizationPhone $phone
     */
    public function addPhone(OrganizationPhone $phone)
    {
        if (!$this->phones->contains($phone)) {
            $this->phones->add($phone);
        }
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
     * @param ArrayCollection|PersistentCollection $emails
     */
    public function setEmails($emails): void
    {
        $this->emails = $emails;
    }
}
