<?php

namespace Src\Entity;




use DateTime;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\UuidInterface;
use Src\Repository\OrganizationAppRepository;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;


/**
 * @ORM\Entity(repositoryClass=OrganizationAppRepository::class)
 * @ORM\Table(name="organizations_apps")
 * @UniqueEntity(
 *     fields={"client_id"},
 *     errorPath="client_id",
 *     message="This application already exists"
 * )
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
	 * @ORM\Column(type="string", length=32, unique=true, nullable=true)
	 */
	private ?string $client_id;

	/**
	 * @ORM\Column(type="string", length=64, nullable=true)
	 */
	private ?string $client_secret;

	/**
	 * @Assert\NotBlank
	 * @Assert\Length(min="3", max="100")
	 * @Assert\Length(min="3", max="100")
	 * @Assert\Regex("/^[A-zА-яё\- ]+/")
	 * @ORM\Column(type="string", length=100)
	 */
	private ?string $name;

	/**
	 * @ORM\Column(type="string", length=255, nullable=true)
	 */
	private ?string $callback_url;

	/**
	 * @var Organization|null
	 * @Assert\NotBlank
	 * @ORM\ManyToOne(targetEntity="Organization", fetch="EAGER")
	 */
	private ?Organization $organization = null;

	/**
	 * @var string|null
	 * @ORM\Column(type="string", nullable=true)
	 */
	private ?string $refresh_token;

	/**
	 * @var DateTime
	 * @ORM\Column(type="datetime", nullable=true)
	 */
	private DateTime $created_at;

	/**
	 * OrganizationApp constructor.
	 */
    public function __construct()
	{
		$this->created_at = new DateTime();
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
