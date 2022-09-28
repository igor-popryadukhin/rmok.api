<?php

namespace App\Classes;

use App\Entity;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Inherit this class to have additional functionality in your controller.
 *
 * Class AbstractController
 */
abstract class AbstractController extends \Symfony\Bundle\FrameworkBundle\Controller\AbstractController
{
    use LoggerTrait;

    /**
     * @return Entity\User|UserInterface|null
     */
    protected function getUser(): ?UserInterface
    {
        return parent::getUser();
    }
}
