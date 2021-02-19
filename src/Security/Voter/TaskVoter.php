<?php


namespace Src\Security\Voter;


use LogicException;
use Src\Entity\ContactHistory;
use Src\Entity\Task;
use Src\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Class TaskVoter
 *
 * @package Src\Security\Voter
 */
class TaskVoter extends Voter implements VoterInterface
{
		public const SET_RESPONSIBLE = 'task.set_responsible';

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

				if (!$subject instanceof Task) {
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

				return $this->isAttribute($user, self::SET_RESPONSIBLE);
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
					self::SET_RESPONSIBLE,
				];
		}

		static public function getName(): string
		{
				return 'Tasks';
		}
}
