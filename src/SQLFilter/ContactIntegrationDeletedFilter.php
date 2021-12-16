<?php


namespace App\SQLFilter;

use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Filter\SQLFilter;
use App\Entity\ContactIntegrationDeletedFilterableInterface;

/**
 * Class ContactDeletedFilter
 *
 * @package App\SQLFilter
 */
class ContactIntegrationDeletedFilter extends SQLFilter
{
    /**
     * @inheritDoc
     */
    public function addFilterConstraint(ClassMetadata $targetEntity, $targetTableAlias)
    {
        if (!$targetEntity->reflClass->implementsInterface(ContactIntegrationDeletedFilterableInterface::class)) {
            return "";
        }

        return sprintf('%s.deleted = 0', $targetTableAlias);
    }

}
