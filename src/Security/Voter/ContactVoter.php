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
    public const IMPORT_EXPORT = 'contact.import_export';
    /**
     * Просмотр контактов за пределами своей группы
     */
    public const VIEW_OUTSIDE_GROUP = 'contact.view_outside_group';
    public const VIEW_OUTSIDE_PROJECT = 'contact.view_outside_project';
    public const EDIT = 'contact.edit';
    public const DELETE = 'contact.delete';
    public const VIEW_PHONE = 'contact.view_phone';
    public const TRANSFER = 'contact.transfer';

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
            self::VIEW_OUTSIDE_GROUP,
            self::VIEW_OUTSIDE_PROJECT,
            self::EDIT,
            self::DELETE,
            self::VIEW_PHONE,
            self::TRANSFER,
            self::IMPORT_EXPORT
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

        if ($user->isSuperAdmin()) {
            return true;
        }

        return $this->hasAttribute($user, $attribute);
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
