<?php

namespace Src\Validator\PropertyValidator\Constraints;

use Src\DBAL\RoleUseType;
use Src\Security\{Voter\ContactVoter,
    Voter\DevToolVoter,
    Voter\GroupVoter,
    Voter\ProjectVoter,
    Voter\ReportVoter,
    Voter\RoleVoter,
    Voter\SectionVoter,
    Voter\TaskVoter,
    Voter\UserManagementVoter};
use Src\Validator\PropertyValidator\ConstraintBuilder;
use Src\Validator\PropertyValidator\ConstraintInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Class RoleScheme
 *
 * @package Src\Validator\PropertyValidator\Constraints
 */
class RoleScheme implements ConstraintInterface
{

    /**
     * @param ConstraintBuilder $builder
     * @param null              $options
     */
    public function build(ConstraintBuilder $builder, $options = null)
    {
        $builder = $builder->add("name", [
            new Assert\NotBlank()
        ]);

        $builder = $builder->add("use", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\Choice([
                        "choices" => RoleUseType::toArray(),
                        "multiple" => false,
                        "min" => 1
                    ])
                ]
            ])
        ]);

        $builder->add("permissions", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\Choice([
                        "message" => "Выбранные вами значения не является допустимыми",
                        "choices" => $this->availablePermissions(),
                        "multiple" => true
                    ])
                ]
            ])
        ]);

    }


    private function availablePermissions(): array
    {
        return array_merge(
            ContactVoter::getPermissions(),
            UserManagementVoter::getPermissions(),
            TaskVoter::getPermissions(),
            DevToolVoter::getPermissions(),
            ReportVoter::getPermissions(),
            SectionVoter::getPermissions(),
            ProjectVoter::getPermissions(),
            GroupVoter::getPermissions(),
            RoleVoter::getPermissions(),
        );
    }
}