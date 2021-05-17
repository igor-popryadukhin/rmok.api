<?php


namespace Src\Security\Voter;


use LogicException;
use Src\Entity\Project;
use Src\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

/**
 * Class ProjectVoter
 *
 * @package Src\Security\Voter
 */
class ProjectVoter extends AbstractVoter implements VoterInterface
{
    public const VIEW = 'project.view';

    static public function getName(): string
    {
        return 'Projects';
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

        if (!$subject instanceof Project) {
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
            self::VIEW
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
            return true; // comment this to test permission based filtering
        }

        switch ($attribute) {
            case self::VIEW:
                return $this->canView($subject, $user);
        }
        throw new LogicException('This code should not be reached!');
    }

    /**
     * @param Project $subject
     * @param User    $user
     *
     * @return bool
     */
    private function canView(Project $subject, User $user): bool
    {
        // Если участник проекта
        if ($subject->getMembers()->contains($user)) {
            return true;
        }

        return $this->hasAttribute($user, self::VIEW);
    }
}
