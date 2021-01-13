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
        $builder
        ->add("project_id", [
			new Assert\NotBlank(),
            new Assert\Positive()
		])

        ->add("first_name", [
            new Assert\NotBlank()
        ])

        ->add("last_name", [
            new Assert\NotBlank()
        ])

        ->add("middle_name", [
            new Assert\NotBlank()
        ])

        ->add("city", [
            new Assert\NotBlank()
        ])

        ->add("region", [
            new Assert\NotBlank()
        ])

        ->add("phones", [
            new Assert\NotBlank()
        ])

        ->add("external_id", [
            new Assert\NotBlank()
        ])

        ->add("user_id", [
            new Assert\NotBlank(),
            new Assert\Positive()
        ])

        ->add("emails",[new Assert\Optional()]);
	}
}