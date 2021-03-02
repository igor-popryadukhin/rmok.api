<?php

namespace Src\Validator\PropertyValidator\Constraints;

use Src\Validator\PropertyValidator\ConstraintBuilder;
use Src\Validator\PropertyValidator\ConstraintInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Class UserSearchScheme
 *
 * @package Src\Validator\PropertyValidator\Constraints
 */
class UserSearchScheme implements ConstraintInterface
{
		public function build(ConstraintBuilder $builder, $options = null)
		{
				$builder->add("q", [
					new Assert\Optional([
						"constraints" => [
							new Assert\Type(["type" => "string"]),
							new Assert\Length(["max" => 255])
						]
					])
				])
					->add("group_id", [
					new Assert\Optional()
				])
					->add("project_id", [
					new Assert\Optional()
				])
					->add("organization_id", [
					new Assert\Optional()
				])
					->add("roles", [
						new Assert\Optional()
					])
					->add("props", [
						new Assert\Optional(
							new Assert\Choice([
								"choices" => ["organization", "role", "pbx_config", "projects", "project", "group"],
								"multiple" => true,
								"min" => 1,
							])
						)
					])
					->add("offset", [
						new Assert\Optional([
							"constraints" => [
								new Assert\PositiveOrZero()
							]
						])
					])
					->add("count", [
						new Assert\Optional([
							"constraints" => [
								new Assert\PositiveOrZero()
							]
						])
					]);
		}
}