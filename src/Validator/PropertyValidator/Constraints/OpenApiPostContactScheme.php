<?php
namespace Src\Validator\PropertyValidator\Constraints;

use Src\Validator\PropertyValidator\ConstraintBuilder;
use Src\Validator\PropertyValidator\ConstraintInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Class OpenApiPostContactScheme
 * @package Src\Validator\ConstrainsScheme
 */
class OpenApiPostContactScheme implements ConstraintInterface
{

	public function build(ConstraintBuilder $builder, $variant = null)
	{
        $builder->add("project_id", [
			new Assert\NotBlank(),
            new Assert\Positive()
		]);
        $builder->add("first_name", [
            new Assert\NotBlank()
        ]);
        $builder->add("last_name", [
            new Assert\NotBlank()
        ]);
        $builder->add("middle_name", [
            new Assert\NotBlank()
        ]);
        $builder->add("city", [
            new Assert\NotBlank()
        ]);
        $builder->add("region", [
            new Assert\NotBlank()
        ]);
        $builder->add("phones", [
            new Assert\NotBlank()
        ]);
        $builder->add("external_id", [
            new Assert\NotBlank()
        ]);
        $builder->add("user_id", [
            new Assert\NotBlank(),
            new Assert\Positive()
        ]);

        $builder->add("emails",[new Assert\Optional()]);
	}
}