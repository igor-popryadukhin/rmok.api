<?php


namespace App\SQLFilter;

use App\Entity\OwnerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Filter\SQLFilter;

/**
 * Class OwnerFilter
 *
 * @package App\SQLFilter
 */
class OwnerFilter extends SQLFilter
{

    /**
     * @inheritDoc
     */
    public function addFilterConstraint(ClassMetadata $targetEntity, $targetTableAlias)
    {
        // Check if the entity implements the LocalAware interface
        if (!$targetEntity->reflClass->implementsInterface(OwnerInterface::class)) {
            return "";
        }

        if ($this->hasParameter("owner_id")) {
            return sprintf('%s.owner_id = %s', $targetTableAlias, $this->getParameter("owner_id"));
        }

        return "";
    }
}
