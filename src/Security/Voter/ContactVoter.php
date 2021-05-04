<?php


namespace Src\Security\Voter;


use LogicException;
use Src\Entity\Contact;
use Src\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

/**
 * Class ContactVoter
 *
 * @package Src\Security\Voter
 */
class ContactVoter extends AbstractVoter implements VoterInterface
{
    public const CREATE = 'contact.create';
    public const VIEW = 'contact.view';
    public const EDIT = 'contact.edit';
    public const DELETE = 'contact.delete';
    public const VIEW_PHONE = 'contact.view_phone';
    public const TRANSFER = 'contact.transfer';
    public const IMPORT = 'contact.import';

    static public function getName(): string
    {
        return 'Contacts';
    }

    /**
     * @param string $attribute
     * @param mixed  $subject
     *
     * @return bool
     */
    protected function supports(string $attribute, $subject): bool
    {
        if (!in_array($attribute, self::getPermissions())) {
            return false;
        }

        if (!$subject instanceof Contact) {
            return false;
        }

        return true;
    }

    /**
     * @return array
     */
    static public function getPermissions(): array
    {
        return [
            self::CREATE,
            self::VIEW,
            self::EDIT,
            self::DELETE,
            self::VIEW_PHONE,
            self::TRANSFER,
            self::IMPORT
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
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        switch ($attribute) {
            case self::TRANSFER:
                return $this->canTransfer($subject, $user);
            case self::VIEW:
                return $this->canView($subject, $user);
        }

        throw new LogicException('This code should not be reached!');
    }

    /**
     * @param      $subject
     * @param User $user
     *
     * @return bool
     */
    private function canTransfer($subject, User $user)
    {
        return $this->hasAttribute($user, self::TRANSFER);
    }

    /**
     * @param Contact $subject
     * @param User    $user
     *
     * @return bool
     */
    private function canView(Contact $subject, User $user)
    {

        // Если есть грант на просмотр
        if ($this->hasAttribute($user, self::VIEW)) {
            return true;
        }

        if (!$subject->getOwner() instanceof User) {
            return false;
        }
        return $subject->getOwner()->getId() === $user->getId();

    }

}
