<?php
namespace Src\Validator\PropertyValidator\Constraints;

use Src\Validator\PropertyValidator\ConstraintBuilder;
use Src\Validator\PropertyValidator\ConstraintInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Class PBXConfigScheme
 * @package Src\Validator\ConstrainsScheme
 */
class PBXConfigScheme implements ConstraintInterface
{

	public function build(ConstraintBuilder $builder)
	{
		$builder->add("id", [
			new Assert\NotBlank()
		]);

		$builder->add("name", [
			new Assert\NotBlank(),
			new Assert\Length([
				"min" => 3,
				"max" => 100,
			])
		]);
	}
}