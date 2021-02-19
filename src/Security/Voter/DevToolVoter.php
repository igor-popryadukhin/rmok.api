<?php


namespace Src\Security\Voter;


use LogicException;
use Src\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Class DevToolVoter
 *
 * @package Src\Security\Voter
 */
class DevToolVoter extends Voter implements VoterInterface
{
		public const VIEW = 'dev_tool.view';
		public const TOKEN_CREATE = 'dev_tool.token_create';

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
				// Todo: Здесь реализовать проверку поддержки субъекта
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
				if ($user->getRole()->isAdmin()) {
						return true;
				}
				// Могу получить данные пользователя если есть разрешение или это мой профиль
				return $this->isAttribute($user, self::VIEW) or $subject->getId() != $user->getId();
		}

		private function canTokenCreate(User $subject, User $user): bool
		{
				if ($user->getRole()->isAdmin()) {
						return true;
				}

				return $this->isAttribute($user, self::TOKEN_CREATE);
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
					self::VIEW,
					self::TOKEN_CREATE
				];
		}

		static public function getName(): string
		{
				return 'Dev tools';
		}
}
