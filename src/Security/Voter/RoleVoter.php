<?php


namespace Src\Security\Voter;


use LogicException;
use Src\Entity\User;
use Src\Entity\UserRole;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

/**
 * Class SecurityVoter
 *
 * @package Src\Security\Voter
 */
class RoleVoter extends AbstractVoter implements VoterInterface
{
    public const CREATE = "role.create";
    public const VIEW = "role.view";
    public const EDIT = "role.edit";
    public const DELETE = "role.delete";

    static public function getName(): string
    {
        return 'Roles';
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

        if (!$subject instanceof UserRole) {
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

        switch ($attribute) {
            case self::CREATE:
                return $this->canCreate($subject, $user);
            case self::VIEW:
                return $this->canView($subject, $user);
            case self::EDIT:
                return $this->canEdit($subject, $user);
            case self::DELETE:
                return $this->canDelete($subject, $user);
        }

        throw new LogicException('This code should not be reached!');
    }

    /**
     * Вернёт true если пользователь имеет атрибут self::CREATE и субъект в его организации
     *
     * @param UserRole $subject
     * @param User     $user
     *
     * @return bool
     */
    private function canCreate(UserRole $subject, User $user)
    {
        return $this->hasAttribute($user, self::CREATE) && $subject->getOrganization()->getId() === $user->getOrganization()->getId();
    }

    /**
     * Вернёт true если пользователь имеет атрибут self::VIEW и субъект в его организации
     *
     * @param UserRole $subject
     * @param User     $user
     *
     * @return bool
     */
    private function canView(UserRole $subject, User $user)
    {
        return $this->hasAttribute($user, self::VIEW) && $subject->getOrganization()->getId() === $user->getOrganization()->getId();
    }

    /**
     * Вернёт true если пользователь имеет атрибут self::EDIT и субъект в его организации
     *
     * @param UserRole $subject
     * @param User     $user
     *
     * @return bool
     */
    private function canEdit(UserRole $subject, User $user)
    {
        return $this->hasAttribute($user, self::EDIT) && $subject->getOrganization()->getId() === $user->getOrganization()->getId();
    }

    /**
     * Вернёт true если пользователь имеет атрибут self::DELETE и субъект в его организации
     *
     * @param UserRole $subject
     * @param User     $user
     *
     * @return bool
     */
    private function canDelete(UserRole $subject, User $user)
    {
        return $this->hasAttribute($user, self::DELETE) && $subject->getOrganization()->getId() === $user->getOrganization()->getId();
    }


}
