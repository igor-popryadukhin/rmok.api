<?php


namespace Src\SQLFilter;

use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Filter\SQLFilter;
use LogicException;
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

        if (!$this->hasParameter("deleted_at")) {
            throw new LogicException("Expected 'deleted_at' parameter");
        }

        return sprintf('%s.deleted_at IS NULL', $targetTableAlias);
    }

}
