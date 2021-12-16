<?php


namespace App\SQLFilter;

use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Filter\SQLFilter;
use App\Entity\ContactInProject;

/**
 * Class ContactProjectFilter
 *
 * @package App\SQLFilter
 */
class ContactProjectFilter extends SQLFilter
{

    /**
     * @inheritDoc
     */
    public function addFilterConstraint(ClassMetadata $targetEntity, $targetTableAlias)
    {
        // Check if the entity implements the LocalAware interface
        if (!$targetEntity->reflClass->implementsInterface(ContactInProject::class)) {
            return "";
        }

        if ($this->hasParameter("project_id")) {
            return sprintf('%s.project_id = %s', $targetTableAlias, $this->getParameter("project_id"));
        }

        return "";
    }
}
