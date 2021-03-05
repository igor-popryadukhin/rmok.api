<?php


namespace Src\Security\Voter;


use Src\Entity\Contact;
use Src\Entity\User;
use Src\Entity\UserRole;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

/**
 * Class ContactVoter
 *
 * @package Src\Security\Voter
 */
class ContactVoter extends AbstractVoter implements VoterInterface
{
		public const CREATE     = 'contact.create';
		public const VIEW       = 'contact.view';
		public const EDIT       = 'contact.edit';
		public const DELETE     = 'contact.delete';
		public const VIEW_PHONE = 'contact.view_phone';

		/**
		 * @param string $attribute
		 * @param mixed $subject
		 *
		 * @return bool
		 */
		protected function supports(string $attribute, $subject): bool
		{
				if (!in_array($attribute, self::getPermissions())) {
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
		 *
		 * @return bool
		 */
		protected function voteOnAttribute(string $attribute, $subject, TokenInterface $token): bool
		{
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        if ($user->isSuperAdmin()){
            return true; // comment this to test voting logic
        }

        switch ($attribute) {
            case self::CREATE:
                return $this->canCreate($user);
            case self::VIEW:
                return $this->canView($user);
            case self::EDIT:
                return $this->canEdit($user);
            case self::DELETE:
                return $this->canDelete($user);
            case self::VIEW_PHONE:
                return $this->canViewPhone($user);

        }

        throw new LogicException('This code should not be reached!');
		}

    /**
     * @param User $user
     *
     * @return bool
     */
    private function canCreate(User $user): bool
    {
        return $this->hasAttribute($user, self::CREATE);
    }

    /**
     * @param User $user
     *
     * @return bool
     */
    private function canView(User $user): bool
    {
        return $this->hasAttribute($user, self::VIEW);
    }

    /**
     * @param User $user
     *
     * @return bool
     */
    private function canEdit(User $user): bool
    {
        return $this->hasAttribute($user, self::EDIT);
    }

    /**
     * @param User $user
     *
     * @return bool
     */
    private function canDelete(User $user): bool
    {
        return $this->hasAttribute($user, self::DELETE);
    }

    /**
     * @param User $user
     *
     * @return bool
     */
    private function canViewPhone(User $user): bool
    {
        return $this->hasAttribute($user, self::VIEW_PHONE);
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
				];
		}

    static public function getName(): string
    {
        return 'Contacts';
    }

}
