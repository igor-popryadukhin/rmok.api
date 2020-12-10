<?php
namespace Src\Validator\PropertyValidator\Constraints;

use Src\Validator\PropertyValidator\ConstraintBuilder;
use Src\Validator\PropertyValidator\ConstraintInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Class ProjectScheme
 * @package Src\Validator\PropertyValidator\Constraints
 */
class ProjectScheme implements ConstraintInterface
{

	public function build(ConstraintBuilder $builder)
	{
		$builder->add("name", [
			new Assert\NotBlank(),
			new Assert\Length(["max" => 255])
		]);
		$builder->add("organization_id", [
			new Assert\Type(['type' => 'integer']),
			new Assert\Positive()
		]);
		$builder->add("statuses", [
			new Assert\Type("array"),
			new Assert\Count(["min" => 1]),
			new Assert\All([
				new Assert\Collection([
					"name" => [
						new Assert\NotBlank(),
						new Assert\Type(['type' => 'string'])
					],
					"color" => [
						new Assert\NotBlank(),
						new Assert\Type(['type' => 'string'])
					],
					"children" => [
						new Assert\Type("array"),
						new Assert\Count(["min" => 1])
					],
				]),
			]),
		]);
		$builder->add("members", [
			new Assert\Type("array"),
			new Assert\Count(["min" => 1]),
		]);
	}
}