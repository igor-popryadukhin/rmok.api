<?php


namespace Src\Security\Voter;

use Src\Entity\Permission;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

/**
 * Class PermissionVoter
 *
 * @package Src\Security\Voter
 */
class PermissionVoter extends AbstractVoter
{

    /**
     * Determines if the attribute and subject are supported by this voter.
     *
     * @param string $attribute An attribute
     * @param mixed  $subject   The subject to secure, e.g. an object the user wants to access or any other PHP type
     *
     * @return bool True if the attribute and subject are supported, false otherwise
     */
    protected function supports(string $attribute, $subject)
    {
        return true;
    }

    /**
     * Perform a single access check operation on a given attribute, subject and token.
     * It is safe to assume that $attribute and $subject already passed the "supports()" method check.
     *
     * @param mixed $subject
     *
     * @return bool
     */
    protected function voteOnAttribute(string $attribute, $subject, TokenInterface $token)
    {
        return $token->getUser()
            ->getRole()
            ->getPermissions()
            ->exists(function ($i, Permission $e) use ($attribute) {
                return $attribute === $e->getValue();
            });
    }
}
