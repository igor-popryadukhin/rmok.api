<?php

namespace App\Validator\PropertyValidator\Constraints;

use Exception;
use libphonenumber\PhoneNumberUtil;
use App\Validator\PropertyValidator\ConstraintBuilder;
use App\Validator\PropertyValidator\ConstraintInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;


class OrganizationScheme implements ConstraintInterface
{
    public function build(ConstraintBuilder $builder, $options = null)
    {
        $builder->add("name", [
            new Assert\NotBlank(),
            new Assert\Regex([
                "pattern" => "/[A-zА-я0-9_\- ]+/i",
                "message" => "Название компании содержит недопустимые символы."
            ]),
            new Assert\Length([
                "min" => 3,
                "max" => 255,
                "maxMessage" => "Название компании слишком длинное. Должно быть равно {{ limit }} символам или меньше.",
                "minMessage" => "Название компании слишком короткое. Должно быть равно {{ limit }} символам или больше."
            ])
        ]);
        $builder->add("site", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\Regex(["pattern" => "/[a-zа-я._\-]+/i"]),
                    new Assert\Length(["max" => 255])
                ]
            ])
        ]);
        $builder->add("inn", [
            new Assert\Optional()
        ]);
        $builder->add("cpp", [
            new Assert\Optional()
        ]);
        $builder->add("email", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\Email()
                ]
            ])
        ]);
        $builder->add("phone", [
            new Assert\Optional([
                "constraints" => [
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
        ]);
        $builder->add("sphere_activity", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\Length([
                        "max" => 3000,
                        "maxMessage" => "Сфера деятельности содержит слишком длинное значение. Должно быть равно {{ limit }} символам или меньше."
                    ])
                ]
            ])
        ]);
        $builder->add("description", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\Length([
                        "max" => 3000,
                        "maxMessage" => "Описание слишком длинное. Должно быть равно {{ limit }} символам или меньше."
                    ])
                ]
            ])
        ]);
        $builder->add("city", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\Length([
                        "max" => 255,
                        "maxMessage" => "Значение города слишком длинное. Должно быть равно {{ limit }} символам или меньше."
                    ])
                ]
            ])
        ]);
        $builder->add("region", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\Length([
                        "max" => 255,
                        "maxMessage" => "Значение региона слишком длинное. Должно быть равно {{ limit }} символам или меньше."
                    ])
                ]
            ])
        ]);
        $builder->add("address", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\Length([
                        "max" => 255,
                        "maxMessage" => "Значение адреса слишком длинное. Должно быть равно {{ limit }} символам или меньше."
                    ])
                ]
            ])
        ]);
        $builder->add("responsible", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\Type([
                        "type" => "integer"
                    ]),
                    new Assert\PositiveOrZero()
                ]
            ])
        ]);
        $builder->add("tags", [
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