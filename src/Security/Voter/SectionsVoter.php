<?php


namespace Src\Security\Voter;


use Src\Entity\Contact;
use Src\Entity\User;
use Src\Entity\UserRole;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Class SectionsVoter
 *
 * @package Src\Security\Voter
 */
class SectionsVoter extends Voter implements VoterInterface
{
		public const ORGANIZATION = 'section.organization';
		public const USERS = 'section.users';
		public const GROUPS = 'section.groups';
		public const PROJECTS = 'section.projects';
		public const STATISTICS = 'section.statistics';
		public const CONTACTS = 'section.contacts';

		/**
		 * @param string $attribute
		 * @param mixed $subject
		 *
		 * @return bool
		 */
		protected function supports(string $attribute, $subject): bool
		{
				return false;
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

				return false;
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
				return 'Sections';
		}

		/**
		 * @return array
		 */
		static public function getPermissions(): array
		{
				return [
					self::ORGANIZATION,
					self::CONTACTS,
					self::PROJECTS,
					self::STATISTICS,
					self::USERS,
					self::GROUPS,
				];
		}
}
