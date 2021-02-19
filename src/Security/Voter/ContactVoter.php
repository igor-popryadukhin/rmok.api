<?php


namespace Src\Security\Voter;


use Src\Entity\Contact;
use Src\Entity\User;
use Src\Entity\UserRole;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Class ContactVoter
 *
 * @package Src\Security\Voter
 */
class ContactVoter extends Voter implements VoterInterface
{
		public const CREATE = 'contact.create';
		public const READ = 'contact.view';
		public const UPDATE = 'contact.edit';
		public const DELETE = 'contact.delete';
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

				$role = $user->getRole();

				if (!$role instanceof UserRole) {
						return false;
				}

				$attributes = array_unique(array_merge($user->getPermissions(), $role->getPermissions()), SORT_REGULAR);

				return in_array($attribute, $attributes);
		}

		/**
		 * @param $user
		 * @param string $attribute
		 *
		 * @return bool
		 */
		function isAttribute(User $user, string $attribute): bool
		{
				return $user->getRole()->getPermissions()->exists(function ($i, $e) use ($attribute) {
						return $attribute === $e->getName();
				});
		}

		static public function getName(): string
		{
				return 'Contacts';
		}

		/**
		 * @return array
		 */
		static public function getPermissions(): array
		{
				return [
					self::CREATE,
					self::READ,
					self::UPDATE,
					self::DELETE,
					self::VIEW_PHONE,
				];
		}
}
