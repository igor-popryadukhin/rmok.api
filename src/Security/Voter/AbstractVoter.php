<?php

namespace Src\Security\Voter;

use Src\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Абстрактный класс AbstractVoter
 * Базовый класс для всех Voter'ов, создежащий реализацию повторяющегося метода hasAttribute()
 *
 * @package Src\Security\Voter
 */
abstract class AbstractVoter extends Voter 
{
    /**
     * Проверяет разрешения (permissions) роли пользователя на конкретный атрибут
     *
     * @param User $user
     * @param string $attribute
     *
     * @return bool
     */
    protected function hasAttribute(User $user, string $attribute): bool
    {
        return $user->getRole()->getPermissions()->exists(function ($i, $e) use ($attribute) {
            return $attribute === $e->getName();
        });
    }
}
