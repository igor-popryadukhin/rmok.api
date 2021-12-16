<?php


namespace App\Security\Open;


use Symfony\Component\PropertyAccess\PropertyAccess;

/**
 * Этот класс предназначен для хранения полезной нагрузки JWT и доступ к ним через PropertyAccess
 * Class JWTTokenStorage
 *
 * @package App\Security\Open
 */
class JWTTokenStorage
{
    private $propertyAccess;
    private $payload;

    /**
     * JWTTokenStorage constructor.
     */
    public function __construct()
    {
        $this->propertyAccess = PropertyAccess::createPropertyAccessor();
    }

    /**
     * @param string $name
     *
     * @return mixed|null
     */
    public function get(string $name)
    {
//		if (!$this->propertyAccess->isReadable($this->payload, "[$name]")) {
//			throw new InvalidPropertyPathException("")
//		}
        return $this->propertyAccess->getValue($this->payload, "[$name]");
    }

    /**
     * @return mixed
     */
    public function getPayload()
    {
        return $this->payload;
    }

    /**
     * @param mixed $payload
     */
    public function setPayload($payload): void
    {
        $this->payload = $payload;
    }
}