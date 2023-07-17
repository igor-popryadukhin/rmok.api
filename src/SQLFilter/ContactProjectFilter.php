<?php

namespace App\SQLFilter;

use App\Entity\ContactInProject;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Filter\SQLFilter;

/**
 * Class ContactProjectFilter.
 */
class ContactProjectFilter extends SQLFilter
{
    /**
     * {@inheritDoc}
     */
    public function addFilterConstraint(ClassMetadata $targetEntity, $targetTableAlias): string
    {
        // Check if the entity implements the LocalAware interface
        if (!$targetEntity->reflClass->implementsInterface(ContactInProject::class)) {
            return '';
        }

        if ($this->hasParameter('project_id')) {
            return sprintf('%s.project_id = %s', $targetTableAlias, $this->getParameter('project_id'));
        }

        return '';
    }
}
