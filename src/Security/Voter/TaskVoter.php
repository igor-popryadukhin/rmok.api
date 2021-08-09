<?php


namespace Src\Security\Voter;


use LogicException;
use Src\Entity\Task;
use Src\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

/**
 * Class TaskVoter
 *
 * @package Src\Security\Voter
 */
class TaskVoter extends AbstractVoter implements VoterInterface
{
    public const SET_RESPONSIBLE = 'task.set_responsible';
    public const FILTER_BY_PROJECTS = 'task.filter_by_projects';

    static public function getName(): string
    {
        return 'Tasks';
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

        if (!$subject instanceof Task) {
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
            self::SET_RESPONSIBLE,
            self::FILTER_BY_PROJECTS,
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
            case self::SET_RESPONSIBLE:
                return $this->canSetResponsible($subject, $user);
        }

        throw new LogicException('This code should not be reached!');
    }

    /**
     * @param Task $subject
     * @param User $user
     *
     * @return bool
     */
    private function canSetResponsible(Task $subject, User $user): bool
    {
        if ($subject->getPerformer() instanceof User) {
            if ($subject->getPerformer()->getId() === $user->getId()) {
                return true;
            }
        }

        return $this->hasAttribute($user, self::SET_RESPONSIBLE);
    }
}
