<?php

namespace Src\Validator\PropertyValidator\Constraints;

use Src\Security\{Voter\ContactVoter,
	Voter\DevToolVoter,
	Voter\GroupVoter,
	Voter\ProjectVoter,
	Voter\ReportVoter,
	Voter\RestrictionsVoter,
	Voter\RoleVoter,
	Voter\SectionsVoter,
	Voter\TaskVoter,
	Voter\UserVoter};
use Src\Validator\PropertyValidator\ConstraintBuilder;
use Src\Validator\PropertyValidator\ConstraintInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Class RoleScheme
 *
 * @package Src\Validator\PropertyValidator\Constraints
 */
class RoleScheme implements ConstraintInterface
{

		public function build(ConstraintBuilder $builder, $options = null)
		{
				if (in_array("create", $options)) {
						$builder->add("name", [
							new Assert\NotBlank()
						]);
				} else {
						$builder->add("name", [
							new Assert\Optional([
								"constraints" => [
									new Assert\NotBlank()
								]
							])
						]);
				}

				$builder->add("permissions", [
					new Assert\Optional([
						"constraints" => [
							new Assert\Choice([
								"message" => "Выбранные вами значения не является допустимыми",
								"choices" => $this->availablePermissions(),
								"multiple" => true
							])
						]
					])
				]);

		}


		private function availablePermissions(): array
		{
				return array_merge(
					ContactVoter::getPermissions(),
					UserVoter::getPermissions(),
					TaskVoter::getPermissions(),
					DevToolVoter::getPermissions(),
					ReportVoter::getPermissions(),
					SectionsVoter::getPermissions(),
					ProjectVoter::getPermissions(),
					GroupVoter::getPermissions(),
					RoleVoter::getPermissions(),
				);
		}
}