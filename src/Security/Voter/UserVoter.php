<?php


namespace Src\Security\Voter;


use LogicException;
use Src\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

/**
 * Class UserVoter
 *
 * @package Src\Security\Voter
 */
class UserVoter extends AbstractVoter implements VoterInterface
{
    public const CREATE = 'user.create';
    public const VIEW = 'user.view';
    /** @var string Просматривать пользователей за пределами своей группы */
    public const VIEW_OUTSIDE_YOUR_GROUP = 'user.view_outside_your_group';
    public const EDIT = 'user.edit';
    public const DELETE = 'user.delete';
    public const SET_PERMISSION = 'user.set_permission';
    public const SET_PROJECT = 'user.set_project';

    static public function getName(): string
    {
        return 'System users';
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

        if (!$subject instanceof User) {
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
            self::VIEW_OUTSIDE_YOUR_GROUP,
            self::EDIT,
            self::DELETE,
            self::SET_PERMISSION,
            self::SET_PROJECT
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
            case self::CREATE:
                return $this->canCreate($subject, $user);
            case self::VIEW:
                return $this->canView($subject, $user);
            case self::VIEW_OUTSIDE_YOUR_GROUP:
                return $this->canViewOutsideYourGroup($subject, $user);
            case self::EDIT:
                return $this->canEdit($subject, $user);
            case self::DELETE:
                return $this->canDelete($subject, $user);
            case self::SET_PERMISSION:
                return $this->canSetPermission($subject, $user);
            case self::SET_PROJECT:
                return $this->canSetProject($subject, $user);
        }

        throw new LogicException('This code should not be reached!');
    }

    /**
     * @param User $subject
     * @param User $user
     *
     * @return bool
     */
    private function canCreate(User $subject, User $user): bool
    {
        // Нельзя создавать супер администраторов
        if ($subject->isSuperAdmin()) {
            return false;
        }

        return $this->hasAttribute($user, self::CREATE);
    }

    /**
     * @param User $subject
     * @param User $user
     *
     * @return bool
     */
    private function canView(User $subject, User $user): bool
    {
        // Могу получить данные пользователя если есть разрешение или это мой профиль
        return $this->hasAttribute($user, self::VIEW) or $subject->getId() != $user->getId();
    }

    /**
     * @param User $subject
     * @param User $user
     *
     * @return bool
     */
    private function canViewOutsideYourGroup(User $subject, User $user): bool
    {
        return $this->hasAttribute($user, self::VIEW_OUTSIDE_YOUR_GROUP);
    }

    /**
     * @param User $subject
     * @param User $user
     *
     * @return bool
     */
    private function canEdit(User $subject, User $user): bool
    {
        // Пользователь НЕ super-admin не может редакитровать пользователя который super admin даже при наличии пермишена users.edit !
        if (!$user->isSuperAdmin() && $subject->isSuperAdmin()) {
            return false;
        }

        // Могу редактировать если есть разрешение или это мой профиль
        return $this->hasAttribute($user, self::EDIT) or $subject->getId() == $user->getId();
    }

    /**
     * @param User $subject
     * @param User $user
     *
     * @return bool
     */
    private function canDelete(User $subject, User $user): bool
    {
        // Могу удалить пользователя если есть разрешение и это не мой профиль
        return $this->hasAttribute($user, self::DELETE) and $subject->getId() !== $user->getId();
    }

    /**
     * @param User $subject
     * @param User $user
     *
     * @return bool
     */
    private function canSetPermission(User $subject, User $user): bool
    {
        // Могу установить разрешения для пользователя если есть разрешение и это не мой профиль
        return $this->hasAttribute($user, self::SET_PERMISSION) and $subject->getId() != $user->getId();
    }

    /**
     * @param User $subject
     * @param User $user
     *
     * @return bool
     */
    private function canSetProject(User $subject, User $user): bool
    {
        // Если это мой профиль
        if ($subject->getId() == $user->getId()) {
            return true;
        }
        // Могу установить проект пользователю если есть разрешение и это не мой профиль
        return $this->hasAttribute($user, self::SET_PROJECT);
    }
}
