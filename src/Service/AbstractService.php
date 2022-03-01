<?php

namespace App\Service;

use App\Entity\User;
use App\Exception\Http\AccessDeniedException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use LogicException;
use Psr\Container\ContainerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
abstract class AbstractService
{
    /**
     * @required
     */
    public ContainerInterface $container;
    /**
     * @required
     */
    public ValidatorInterface $validator;

    /**
     * @return EntityManagerInterface
     * @throws \Psr\Container\ContainerExceptionInterface
     * @throws \Psr\Container\NotFoundExceptionInterface
     */
    protected function getEntityManager(): EntityManagerInterface
    {
        return $this->getDoctrine()->getManager();
    }

    /**
     * Shortcut to return the Doctrine Registry service.
     *
     * @return \Doctrine\Persistence\ManagerRegistry
     * @throws \Psr\Container\ContainerExceptionInterface
     * @throws \Psr\Container\NotFoundExceptionInterface
     */
    protected function getDoctrine(): ManagerRegistry
    {
        if (!$this->container->has('doctrine')) {
            throw new LogicException('The DoctrineBundle is not registered in your application. Try running "composer require symfony/orm-pack".');
        }

        return $this->container->get('doctrine');
    }

    /**
     * @return \App\Entity\User
     * @throws \App\Exception\Http\AccessDeniedException
     * @throws \Psr\Container\ContainerExceptionInterface
     * @throws \Psr\Container\NotFoundExceptionInterface
     */
    protected function getUser(): User
    {
        if (!$this->container->has('security.token_storage')) {
            throw new \LogicException('The SecurityBundle is not registered in your application. Try running "composer require symfony/security-bundle".');
        }

        if (null === $token = $this->container->get('security.token_storage')->getToken()) {
            throw new AccessDeniedException("Access denied.");
        }

        if (!\is_object($user = $token->getUser())) {
            // e.g. anonymous authentication
            throw new AccessDeniedException("Access denied.");
        }

        return $user;
    }
}