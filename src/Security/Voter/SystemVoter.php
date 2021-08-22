<?php


namespace Src\Security\Voter;


use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

/**
 * Class SystemVoter
 *
 * @package Src\Security\Voter
 */
class SystemVoter extends AbstractVoter implements VoterInterface
{
    public const EDIT_ROLE = 'EDIT_ROLE';

    static public function getName(): string
    {
        return 'System';
    }

    /**
     * @param string $attribute
     * @param mixed  $subject
     *
     * @return bool
     */
    protected function supports(string $attribute, $subject): bool
    {
        return false;
    }

    /**
     * @return array
     */
    static public function getPermissions(): array
    {
        return [
            self::EDIT_ROLE
        ];
    }

    /**
     * @param string         $attribute
     * @param mixed          $subject
     * @param TokenInterface $token
     *
     * @return bool
     */
    protected function voteOnAttribute(string $attribute, $subject, TokenInterface $token): bool
    {
        return false;
    }

}
