<?php

namespace Src\Entity;




use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\UuidInterface;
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
	 * @ORM\Column(type="string", length=64, unique=true, nullable=true)
	 */
	private ?string $client_id;

	/**
	 * @ORM\Column(type="string", length=64, unique=true, nullable=true)
	 */
	private ?string $client_secret;

	/**
	 * @ORM\Column(type="string", length=100)
	 */
	private ?string $name;

	/**
	 * @ORM\Column(type="string", nullable=true)
	 */
	private ?string $callback_url;

	/**
	 * @var Organization|null
	 * @ORM\ManyToOne(targetEntity="Organization", fetch="EAGER")
	 */
	private ?Organization $organization = null;

	/**
	 * @var string|null
	 * @ORM\Column(type="string", nullable=true)
	 */
	private ?string $refresh_token;

	/**
	 * OrganizationApp constructor.
	 */
    public function __construct()
	{
		 //$this->client_id = Uuid::uuid4();
		 //$this->client_secret = Uuid::uuid4();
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
	public function getRefreshToken(): ?string
	{
		return $this->refresh_token;
	}

	/**
	 * @param string|null $refresh_token
	 */
	public function setRefreshToken(?string $refresh_token): void
	{
		$this->refresh_token = $refresh_token;
	}

	/**
	 * @return UuidInterface|string|null
	 */
	public function getClientId()
	{
		return $this->client_id;
	}

	/**
	 * @param UuidInterface|string|null $client_id
	 */
	public function setClientId($client_id): void
	{
		$this->client_id = $client_id;
	}

	/**
	 * @return string|null
	 */
	public function getClientSecret()
	{
		return $this->client_secret;
	}

	/**
	 * @param string|null $client_secret
	 */
	public function setClientSecret($client_secret): void
	{
		$this->client_secret = $client_secret;
	}
}
