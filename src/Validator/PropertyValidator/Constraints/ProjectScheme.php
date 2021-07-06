<?php

namespace Src\Validator\PropertyValidator\Constraints;

use Src\Validator\PropertyValidator\ConstraintBuilder;
use Src\Validator\PropertyValidator\ConstraintInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Class ProjectScheme
 *
 * @package Src\Validator\PropertyValidator\Constraints
 */
class ProjectScheme implements ConstraintInterface
{

    public function build(ConstraintBuilder $builder, $options = null)
    {
        $builder->add("name", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\NotBlank(),
                    new Assert\Length(["max" => 255])
                ]
            ])
        ]);
        $builder->add("organization_id", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\NotBlank(),
                    new Assert\Positive()
                ]
            ])
        ]);
        $builder->add("statuses", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\Type("array"),
                    new Assert\Count(["min" => 1, "minMessage" => "Minimum number of statuses = 1"]),
                    new Assert\All([
                        new Assert\Collection([
                            "id" => [
                                new Assert\Optional([
                                    "constraints" => [
                                        new Assert\NotBlank()
                                    ]
                                ])
                            ],
                            "name" => [
                                new Assert\NotBlank(),
                                new Assert\Type(["type" => "string"])
                            ],
                            "color" => [
                                new Assert\NotBlank(),
                                new Assert\Type(["type" => "string"])
                            ],
                            "children" => [
                                new Assert\Type("array"),
                                new Assert\Count(["min" => 1, "minMessage" => "Add at least one item to the call status group"])
                            ],
                        ])
                    ]),
                ]
            ])
        ]);
        $builder->add("members", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\Type("array"),
                    new Assert\Count(["min" => 1]),
                ]
            ])
        ]);
        $builder->add("scenario", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\Type(["type" => "string"]),
                ]
            ])
        ]);
    }
}