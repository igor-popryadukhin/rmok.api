<?php


namespace Src\Security\Voter;


use Src\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Class UserVoter
 * @package Src\Security\Voter
 */
class UserVoter extends Voter implements VoterInterface
{
    public const CREATE = 'user_create';
    public const READ = 'user_read';
    public const UPDATE = 'user_update';
    public const DELETE = 'user_delete';

    /**
     * @param string $attribute
     * @param mixed $subject
     * @return bool
     */
    protected function supports(string $attribute, $subject)
    {
        if (!in_array($attribute, self::getAttributes())) {
            return false;
        }

        if ($subject !== User::class) {
            return false;
        }

        return true;
    }


    /**
     * @param string $attribute
     * @param mixed $subject
     * @param TokenInterface $token
     * @return bool
     */
    protected function voteOnAttribute(string $attribute, $subject, TokenInterface $token)
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        return in_array($attribute, $user->getAttributes());
    }

    /**
     * @return array
     */
    static public function getAttributes()
    {
        return [
            self::CREATE,
            self::READ,
            self::UPDATE,
            self::DELETE,
        ];
    }
}
