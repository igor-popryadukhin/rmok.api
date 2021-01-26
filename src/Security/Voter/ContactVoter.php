<?php


namespace Src\Security\Voter;


use Src\Entity\Contact;
use Src\Entity\User;
use Src\Entity\UserRole;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Class ContactVoter
 * @package Src\Security\Voter
 */
class ContactVoter extends Voter implements VoterInterface
{
    public const CREATE = 'contact_create';
    public const READ = 'contact_read';
    public const UPDATE = 'contact_update';
    public const DELETE = 'contact_delete';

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

        if ($subject !== Contact::class) {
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

        $role = $user->getRole();

        if (!$role instanceof UserRole) {
            return false;
        }

        $attributes = array_unique(array_merge($user->getAttributes(), $role->getAttributes()), SORT_REGULAR);

        return in_array($attribute, $attributes);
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
