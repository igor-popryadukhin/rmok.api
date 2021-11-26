<?php

namespace Src\Component\Autodialer;

use Doctrine\Bundle\DoctrineBundle\Registry;
use Exception;
use PHPAMI\Client\PHPAMIClient;
use Redis;
use Src\Service\SSENotification;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
abstract class AbstractMode
{
    private PHPAMIClient $amiClient;
    private SSENotification $SSENotification;
    private ?Redis $redisClient;
    private array $deviceStateList = [];
    private $doctrine;


    /**
     * @param \Symfony\Component\DependencyInjection\ContainerInterface $container
     *
     * @throws \Exception
     */
    public function __construct(
        private ContainerInterface $container
    )
    {
        if (!$container->has("doctrine")) {
            throw new Exception("Required doctrine! composer require symfony/orm-pack");
        }

        if (!$container->has("amiClient")) {
            throw new Exception("Required AMI Client!");
        }

        if (!$container->has("redisClient")) {
            throw new Exception("Required Redis Client!");
        }

        $this->amiClient = $container->get("amiClient");
        $this->SSENotification = $container->get("SSENotification");
        $this->redisClient = $this->container->get("redisClient");
    }

    /**
     * @return \PHPAMI\Client\PHPAMIClient
     */
    public function getAmiClient(): PHPAMIClient
    {
        return $this->amiClient;
    }

    /**
     * @return \Src\Service\SSENotification
     */
    public function getSSENotification(): SSENotification
    {
        return $this->SSENotification;
    }

    /**
     * @return \Doctrine\Bundle\DoctrineBundle\Registry|null
     */
    public function getDoctrine(): Registry|null
    {
        return $this->container->get("doctrine");
    }

    /**
     * @param string $device
     *
     * @return bool
     */
    protected function isDeviceAvailable(string $device): bool
    {
        $this->refreshDeviceStateList();

        foreach ($this->deviceStateList as $item) {
            if (strpos($item["device"], $device) > -1 && strtolower($item["state"]) == "not_inuse") {
                return true;
            }
        }
        return false;
    }

    /**
     * @return void
     */
    private function refreshDeviceStateList()
    {
        if ($this->redisClient->exists("ba51c76a-853a-441d-a3e7-0be6d0d7051c")) {
            $data = json_decode($this->redisClient->get("ba51c76a-853a-441d-a3e7-0be6d0d7051c") ?? "[]", true);
            if (is_array($data)) {
                $this->deviceStateList = $data;
            }
        }
    }
}