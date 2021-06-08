<?php

namespace Src\Validator\PropertyValidator\Constraints;

use Src\Validator\PropertyValidator\ConstraintBuilder;
use Src\Validator\PropertyValidator\ConstraintInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Class OpenApiPostContactScheme
 *
 * @package Src\Validator\ConstrainsScheme
 */
class OpenApiPostContactScheme implements ConstraintInterface
{

    public function build(ConstraintBuilder $builder, $options = null)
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
                new Assert\Optional([
                    "constraints" => []
                ])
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
            ->add("emails", [
                new Assert\Optional()
            ])
            ->add("utc_offset", [
                new Assert\Optional([
                    "constraints" => [
                        new Assert\Callback([
                            "callback" => function ($object, ExecutionContextInterface $context) {
                                if (!is_numeric($object)) {
                                    $context
                                        ->buildViolation("Invalid number format")
                                        ->addViolation();
                                }
                            }
                        ])
                    ]
                ])
            ])
            ->add("notes", [
                new Assert\Optional()
            ])
            ->add("tags", [
                new Assert\Optional()
            ])
            ->add("address", [
                new Assert\Optional()
            ]);
    }
}
