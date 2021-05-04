<?php


namespace Src\SQLFilter;

use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Filter\SQLFilter;
use Src\Entity\ContactDeletedFilterableInterface;

/**
 * Class ContactDeletedFilter
 *
 * @package Src\SQLFilter
 */
class ContactDeletedFilter extends SQLFilter
{
    /**
     * @inheritDoc
     */
    public function addFilterConstraint(ClassMetadata $targetEntity, $targetTableAlias)
    {
        // Check if the entity implements the LocalAware interface
        if (!$targetEntity->reflClass->implementsInterface(ContactDeletedFilterableInterface::class)) {
            return "";
        }

        // Проверка на удаление
        // TODO: Возможно не кроссплатформенно!
        return sprintf('%s.deleted_at IS NULL', $targetTableAlias);
    }

}
