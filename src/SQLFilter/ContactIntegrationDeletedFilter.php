<?php


namespace App\SQLFilter;

use App\Entity\ContactIntegrationDeletedFilterableInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Filter\SQLFilter;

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
