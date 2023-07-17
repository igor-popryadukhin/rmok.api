<?php

namespace App\SQLFilter;

use App\Entity\UserIsDeletedFilterableInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Filter\SQLFilter;

/**
 * Class UserIsDeletedFilter.
 */
class UserIsDeletedFilter extends SQLFilter
{
    /**
     * {@inheritDoc}
     */
    public function addFilterConstraint(ClassMetadata $targetEntity, $targetTableAlias): string
    {
        // Check if the entity implements the LocalAware interface
        if (!$targetEntity->reflClass->implementsInterface(UserIsDeletedFilterableInterface::class)) {
            return '';
        }

        // Проверка на удаление
        // TODO: Возможно не кроссплатформенно!
        return ''; // sprintf('%s.deleted_at IS NULL', $targetTableAlias);
    }
}
