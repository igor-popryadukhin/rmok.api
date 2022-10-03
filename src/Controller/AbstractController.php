<?php

namespace App\Controller;

use App\Classes\LoggerTrait;
use App\Entity;
use Doctrine\ORM;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * Наследуйте этот класс, чтобы иметь дополнительные функциональные возможности в вашем контроллере.
 *
 * @method Entity\User getUser()
 */
abstract class AbstractController extends \Symfony\Bundle\FrameworkBundle\Controller\AbstractController
{
    use LoggerTrait;

    private ORM\EntityManagerInterface $entityManager;

    public function getEntityManager(): ORM\EntityManagerInterface
    {
        return $this->entityManager;
    }

    public function getRepository(string $class): ORM\EntityRepository
    {
        return $this->entityManager->getRepository($class);
    }

    #[Required]
    public function setEntityManager(ORM\EntityManagerInterface $manager)
    {
        $this->entityManager = $manager;
    }
}
