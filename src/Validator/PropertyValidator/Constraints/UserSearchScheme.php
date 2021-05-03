<?php

namespace Src\Validator\PropertyValidator\Constraints;

use Src\DBAL\RoleUseType;
use Src\Validator\PropertyValidator\ConstraintBuilder;
use Src\Validator\PropertyValidator\ConstraintInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Class UserSearchScheme
 *
 * @package Src\Validator\PropertyValidator\Constraints
 */
class UserSearchScheme implements ConstraintInterface
{
    /**
     * @param ConstraintBuilder $builder
     * @param null              $options
     */
    public function build(ConstraintBuilder $builder, $options = null)
    {
        $builder->add("q", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\Type(["type" => "string"]),
                    new Assert\Length(["max" => 255])
                ]
            ])
        ])
            ->add("target_users", [
                new Assert\Optional(
                    new Assert\Type(["type" => "array"])
                )
            ])
            ->add("group_id", [
                new Assert\Optional()
            ])
            ->add("project_id", [
                new Assert\Optional()
            ])
            ->add("organization_id", [
                new Assert\Optional()
            ])
            ->add("role_use", [
                new Assert\Optional(
                    new Assert\Choice([
                        "choices" => RoleUseType::toArray(),
                        "multiple" => false,
                        "min" => 1,
                    ])
                )
            ])
            ->add("props", [
                new Assert\Optional(
                    new Assert\Choice([
                        "choices" => ["organization", "role", "pbx_config", "projects", "project", "group"],
                        "multiple" => true,
                        "min" => 1,
                    ])
                )
            ])
            ->add("order_by", [
                new Assert\Optional(["constraints" => [
                    new Assert\Type(["type" => "array"]),
                    new Assert\Choice([
                        "choices" => ["asc", "desc"],
                        "multiple" => true
                    ])
                ]])
            ])
            ->add("offset", [
                new Assert\Optional([
                    "constraints" => [
                        new Assert\PositiveOrZero()
                    ]
                ])
            ])
            ->add("count", [
                new Assert\Optional([
                    "constraints" => [
                        new Assert\PositiveOrZero()
                    ]
                ])
            ]);
    }
}