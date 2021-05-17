<?php


namespace Src\Security\Voter;

use LogicException;
use Src\Entity\User;
use Src\Entity\UserGroup;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

/**
 * Class ReportVoter
 *
 * @package Src\Security\Voter
 */
class GroupVoter extends AbstractVoter implements VoterInterface
{
    // TODO: добавить эти пермишены в фикстуры и/или добавить вручную в dev/prod БД в таблицу permissions
    public const CREATE = 'group.create';
    public const EDIT = 'group.edit';
    public const DELETE = 'group.delete';

    static public function getName(): string
    {
        return 'Groups';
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

        if (!$subject instanceof UserGroup or !UserGroup::class) {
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
            self::EDIT,
            self::DELETE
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
            return true; // comment this to test voting logic
        }

        switch ($attribute) {
            case self::CREATE:
                return $this->canCreate($user, $subject);
            case self::EDIT:
                return $this->canEdit($user, $subject);
            case self::DELETE:
                return $this->canDelete($user, $subject);

        }

        throw new LogicException('This code should not be reached!');
    }

    /**
     * @param User      $user
     * @param UserGroup $group
     *
     * @return bool
     */
    private function canCreate(User $user, UserGroup $group): bool
    {
        /* Если пользователь НЕ SuperAdmin (т.к. проверка на SuperAdmin была в вызывающем методе)
           и у его роли есть разрешение CREATE на создание группы
           и Id организации пользователя равно Id организации новосозданной группы
           то => разрешаем создание
        */
        if ($this->hasAttribute($user, self::CREATE) &&
            $user->getOrganization()->getId() === $group->getOrganization()->getId()) {
            return true;
        }
        return false;
    }

    /**
     * @param User      $user
     * @param UserGroup $group
     *
     * @return bool
     */
    private function canEdit(User $user, UserGroup $group): bool
    {
        // Проверяю наличие атрибута и сравниваю организации.
        return $this->hasAttribute($user, self::EDIT) && $user->getOrganization()->getId() === $group->getOrganization()->getId();
    }

    /**
     * @param User      $user
     * @param UserGroup $group
     *
     * @return bool
     */
    private function canDelete(User $user, UserGroup $group): bool
    {
        /* Если пользователь НЕ SuperAdmin, то проверяем разрешение DELETE его роли на создание группы
           и чтобы Id организации пользователя было равно Id организации группы (в отличие от SuperAdmin, он может удалять только группу СВОЕЙ организации)
           Если условия выполнены то => разрешаем удаление
        */
        if ($this->hasAttribute($user, self::DELETE) &&
            $user->getOrganization()->getId() === $group->getOrganization()->getId()) {
            return true;
        }
        return false;
    }
}
