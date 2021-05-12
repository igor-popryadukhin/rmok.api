<?php

namespace Src\Validator\PropertyValidator\Constraints;

use Exception;
use libphonenumber\PhoneNumberUtil;
use Src\Validator\PropertyValidator\ConstraintBuilder;
use Src\Validator\PropertyValidator\ConstraintInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Class ContactTransferScheme
 *
 * @package Src\Validator\PropertyValidator\Constraints
 */
class ContactTransferScheme implements ConstraintInterface
{
    /**
     * @param ConstraintBuilder $builder
     * @param null              $options
     */
    public function build(ConstraintBuilder $builder, $options = null)
    {

        $builder->add("filters", [
            new Assert\Optional([
                new Assert\Collection([
                    "tasks" => [
                        new Assert\Optional([
                            "constraints" => [
                                new Assert\Choice([
                                    "multiple" => false,
                                    "choices" => ["available", "unavailable", "overdue", "not_overdue"]
                                ])
                            ]
                        ])
                    ],
                    "tag_ids" => [
                        new Assert\Optional([
                            "constraints" => [
                                new Assert\Regex([
                                    "pattern" => "/^\d+|\d+/"
                                ])
                            ]
                        ])
                    ],
                    "project_id" => [
                        new Assert\Optional([
                            new Assert\Positive()
                        ])
                    ],
                    "responsible_id" => [
                        new Assert\Optional([
                            new Assert\Positive()
                        ])
                    ],
                    "last_call_at" => [
                        new Assert\Optional([
                            new Assert\Positive()
                        ])
                    ],
                    "call_up" => [
                        new Assert\Optional([
                            new Assert\PositiveOrZero()
                        ])
                    ],
                    "contact_created_at" => [
                        new Assert\Optional([
                            new Assert\PositiveOrZero()
                        ])
                    ]
                ])
            ])
        ]);

        $builder->add("target_project", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\NotBlank(),
                    new Assert\Positive()
                ]
            ])
        ]);

        $builder->add("target_users", [
            new Assert\Type("array"),
            new Assert\Count(["min" => 1, "max" => 100]),
            new Assert\All([
                new Assert\Positive()
            ])
        ]);

        $builder->add("target_contacts", [
            new Assert\Type("array"),
            new Assert\Count(["max" => 10000]),
            new Assert\All([
                new Assert\Positive()
            ])
        ]);

        $builder->add("new_date", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\Positive()
                ]
            ])
        ]);

        $builder->add("transfer_history", [
            new Assert\Optional()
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