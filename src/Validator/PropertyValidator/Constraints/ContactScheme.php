<?php

namespace App\Validator\PropertyValidator\Constraints;

use App\Validator\PropertyValidator\ConstraintBuilder;
use App\Validator\PropertyValidator\ConstraintInterface;
use Exception;
use libphonenumber\PhoneNumberUtil;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;


class ContactScheme implements ConstraintInterface
{
    public function build(ConstraintBuilder $builder, $options = null)
    {
        $builder->add("first_name", [
            new Assert\NotBlank(),
            new Assert\Length(["min" => 1, "max" => 255])
        ]);
        $builder->add("last_name", [
            new Assert\NotBlank(),
            new Assert\Length(["min" => 1, "max" => 255])
        ]);
        $builder->add("middle_name", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\Length(["max" => 255])
                ]
            ])
        ]);
        $builder->add("phones", [
            new Assert\Type("array"),
            new Assert\Count(["min" => 1]),
            new Assert\All([
                "constraints" => new Assert\Collection([
                    "label" => [
                        new Assert\Length(["max" => 50])
                    ],
                    "value" => [
                        new Assert\Callback([
                            "callback" => function ($object, ExecutionContextInterface $context) {
                                if (!$this->ValidatePhoneNumber($object)) {
                                    $context
                                        ->buildViolation("Invalid number format")
                                        ->addViolation();
                                }
                            }
                        ])
                    ]
                ])
            ])
        ]);
        $builder->add("emails", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\Type("array"),
                    new Assert\All([
                        "constraints" => new Assert\Collection([
                            "label" => [
                                new Assert\Length(["max" => 100])
                            ],
                            "value" => [
                                new Assert\Email()
                            ]
                        ])
                    ])
                ]
            ])
        ]);
        $builder->add("notes", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\Length(["max" => 1000])
                ]
            ])
        ]);
        $builder->add("city", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\Length(["max" => 255])
                ]
            ])
        ]);
        $builder->add("region", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\Length(["max" => 255])
                ]
            ])
        ]);
        $builder->add("address", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\Length(["max" => 255])
                ]
            ])
        ]);
        $builder->add("tags", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\Type(["type" => "array"]),
                    new Assert\All([
                        "constraints" => new Assert\Collection([
                            "id" => [
                                new Assert\Optional()
                            ],
                            "name" => [
                                new Assert\Length(["max" => 50, "min" => 1])
                            ],
                            "color" => [
                                new Assert\Length(["max" => 9])
                            ]
                        ])
                    ])
                ]
            ])
        ]);
    }


    /**
     * @param string $text
     * @param string $defaultRegion
     *
     * @return bool
     */
    private function ValidatePhoneNumber(string $text, $defaultRegion = "RU"): bool
    {
        $util = PhoneNumberUtil::getInstance();
        try {
            return $util->isValidNumber($util->parse($text, $defaultRegion));
        } catch (Exception $exception) {
            return false;
        }
    }
}