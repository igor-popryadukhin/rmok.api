<?php


namespace App\SQLFilter;

use App\Entity\ProjectInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Filter\SQLFilter;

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
