<?php


namespace Src\Security\Voter;

use LogicException;
use Src\Security\Voter\AbstractVoter;
use Src\Entity\ContactHistory;
use Src\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

/**
 * Class ReportVoter
 *
 * @package Src\Security\Voter
 */
class ReportVoter extends AbstractVoter implements VoterInterface
{
		public const CREATE = 'report.create'; // todo: Для создания отчётов в файл
		public const VIEW_ANY_GROUP = 'report.view_any_group'; // пермишен, который разрешает запрашивать отчёт по любой группе пользователей

		/**
		 * @param string $attribute
		 * @param mixed $subject
		 *
		 * @return bool
		 */
		protected function supports(string $attribute, $subject):bool
		{
				if (!in_array($attribute, self::getPermissions())) {
						return false;
				}

				if (!$subject instanceof ContactHistory) {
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

        if ($user->getSuperAdmin()){
            return true; // comment this to test voting logic
        }

				switch ($attribute) {
						case self::CREATE:
								return $this->canCreate($user);
						case self::VIEW_ANY_GROUP:
								return $this->canViewAnyGroup($user);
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
		private function canViewAnyGroup(User $user) : bool
		{
				return $this->hasAttribute($user, self::VIEW_ANY_GROUP);
		}

		/**
		 * @return array
		 */
		static public function getPermissions(): array
		{
				return [
					self::CREATE,
					self::VIEW_ANY_GROUP
				];
		}

		static public function getName(): string
		{
				return 'Reports';
		}
}
