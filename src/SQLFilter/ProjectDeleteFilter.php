<?php


namespace App\SQLFilter;

use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Filter\SQLFilter;
use App\Entity\ProjectInterface;

/**
 * Class ProjectFilter
 *
 * @package App\SQLFilter
 */
class ProjectDeleteFilter extends SQLFilter
{
    /**
     * @inheritDoc
     */
    public function addFilterConstraint(ClassMetadata $targetEntity, $targetTableAlias): string
    {
        // Check if the entity implements the LocalAware interface
        if (!$targetEntity->reflClass->implementsInterface(ProjectInterface::class)) {
            return "";
        }

        return sprintf('%s.deleted = 0', $targetTableAlias);
    }

}
