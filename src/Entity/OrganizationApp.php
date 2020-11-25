<?php

namespace Src\Entity;




use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;
use Src\Repository\OrganizationAppRepository;


/**
 * @ORM\Entity(repositoryClass=OrganizationAppRepository::class)
 * @ORM\Table(name="organizations_apps")
 */
class OrganizationApp
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private ?int $id;

	/**
	 * @ORM\Id
	 * @ORM\Column(type="uuid", unique=true)
	 */
	private ?string $client_id;

	/**
	 * @ORM\Id
	 * @ORM\Column(type="uuid", unique=true)
	 */
	private ?string $client_secret;

	/**
	 * @ORM\Column(type="string", length=100)
	 */
	private ?string $name;

	/**
	 * @ORM\Column(type="string")
	 */
	private ?string $callback_url;

	/**
	 * OrganizationApp constructor.
	 */
    public function __construct()
	{
		 $this->client_id = Uuid::uuid4();
		 $this->client_secret = Uuid::uuid4();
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
	public function getCallbackUrl(): ?string
	{
		return $this->callback_url;
	}

	/**
	 * @param string|null $callback_url
	 */
	public function setCallbackUrl(?string $callback_url): void
	{
		$this->callback_url = $callback_url;
	}
}
