<?php


namespace Src\Security\Voter;


use LogicException;
use Src\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

/**
 * Class DevToolVoter
 *
 * @package Src\Security\Voter
 */
class DevToolVoter extends AbstractVoter implements VoterInterface
{
    public const VIEW = 'dev_tool.view';
    public const TOKEN_CREATE = 'dev_tool.token_create';

    static public function getName(): string
    {
        return 'Dev tools';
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
        // Todo: Здесь реализовать проверку поддержки субъекта
        return false;
    }

    /**
     * @return array
     */
    static public function getPermissions(): array
    {
        return [
            self::VIEW,
            self::TOKEN_CREATE
        ];
    }

    // TODO: нигде не используется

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
            case self::VIEW:
                return $this->canView($subject, $user);
        }

        throw new LogicException('This code should not be reached!');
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

    private function canTokenCreate(User $subject, User $user): bool
    {
        return $this->hasAttribute($user, self::TOKEN_CREATE);
    }
}
