<?php

namespace Src\Validator\PropertyValidator\Constraints;

use Src\DBAL\TaskType;
use Src\Validator\PropertyValidator\ConstraintBuilder;
use Src\Validator\PropertyValidator\ConstraintInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Class TaskScheme
 *
 * @package Src\Validator\PropertyValidator\Constraints
 */
class TaskScheme implements ConstraintInterface
{

    public function build(ConstraintBuilder $builder, $options = null)
    {
        $builder->add("contact_id", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\NotBlank()
                ]
            ])
        ]);
        $builder->add("description", []);
        $builder->add("performer_id", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\NotBlank()
                ]
            ])
        ]);
        $builder->add("planned_for", [
            new Assert\Positive()
        ]);
        $builder->add("type", [
            new Assert\Choice([
                "message" => "Выбранное вами значение не является допустимым, доступны следующие значения: " . join(", ", TaskType::toArray()),
                "choices" => TaskType::toArray(),
                "min" => 1,
                "max" => 1,
            ])
        ]);
    }
}