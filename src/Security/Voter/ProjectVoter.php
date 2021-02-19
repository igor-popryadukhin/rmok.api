<?php


namespace Src\Security\Voter;


use Doctrine\DBAL\Driver\Mysqli\Exception\UnknownType;
use LogicException;
use Src\DBAL\RoleType;
use Src\Entity\Project;
use Src\Entity\User;
use Src\Normalizer\RoleNormalizer;
use Symfony\Component\Config\Definition\Exception\Exception;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Serializer\Exception\ExtraAttributesException;

/**
 * Class ProjectVoter
 *
 * @package Src\Security\Voter
 */
class ProjectVoter extends Voter implements VoterInterface
{
    public const VIEW = 'project.view';
    public const SET_ORGANIZATION = 'project.set_organization';

    /**
     * @param string $attribute
     * @param mixed $subject
     *
     * @return bool
     */
    protected function supports(string $attribute, $subject)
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
     * @param string $attribute
     * @param mixed $subject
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

				if ($user->getSuperAdmin()) {
						return true; // comment this to test permission based filtering
				}

        switch ($attribute) {
            case self::SET_ORGANIZATION:
                return $this->canSetOrganization($subject, $user);
            case self::VIEW:
                return $this->canView($subject, $user);
        }
        throw new LogicException('This code should not be reached!');
    }

		private function canView(Project $subject, User $user): bool
		{
				// Если участник проекта
				if ($subject->getMembers()->contains($user)) {
						return true;
				}

				return $this->hasAttribute($user, self::VIEW);
		}

    /**
     * @param Project $subject
     * @param User $user
     *
     * @return bool
     */
    private function canSetOrganization(Project $subject, User $user): bool
    {
        return $this->hasAttribute($user, self::SET_ORGANIZATION);
    }

		/**
		 * @param User $user
		 * @param string $attribute
		 *
		 * @return bool
		 */
    private function hasAttribute(User $user, string $attribute): bool
    {
        $permissions = $user->getRole()->getPermissions();
        return $permissions->exists(function ($i, $e) use ($attribute) {
            return $attribute === $e->getName();
        });
    }


    /**
     * @return array
     */
    static public function getPermissions(): array
    {
        return [
          self::VIEW,
          self::SET_ORGANIZATION
        ];
    }

    static public function getName(): string
    {
        return 'Projects';
    }
}
