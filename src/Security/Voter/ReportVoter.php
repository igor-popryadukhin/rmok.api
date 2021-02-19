<?php


namespace Src\Security\Voter;


use LogicException;
use Src\Entity\ContactHistory;
use Src\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Class ReportVoter
 *
 * @package Src\Security\Voter
 */
class ReportVoter extends Voter implements VoterInterface
{
		public const CREATE = 'report.create'; // todo: Для создания отчётов в файл
		public const VIEW = 'report.view';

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

				switch ($attribute) {
						case self::CREATE:
								return $this->canCreate($subject, $user);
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
		private function canCreate(User $subject, User $user): bool
		{
				if ($user->getRole()->isAdmin()) {
						return true;
				}
				return $this->isAttribute($user, self::CREATE);
		}

		/**
		 * @param User $subject
		 * @param User $user
		 *
		 * @return bool
		 */
		private function canView(User $subject, User $user): bool
		{
				if ($user->getRole()->isAdmin()) {
						return true;
				}
				// Могу получить данные пользователя если есть разрешение или это мой профиль
				return $this->isAttribute($user, self::VIEW) or $subject->getId() != $user->getId();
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

		/**
		 * @return array
		 */
		static public function getPermissions(): array
		{
				return [
					self::CREATE,
					self::VIEW
				];
		}

		static public function getName(): string
		{
				return 'Report';
		}
}
