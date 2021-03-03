<?php


namespace Src\SQLFilter;

use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Filter\SQLFilter;
use LogicException;
use Src\Entity\OrganizationInterface;

/**
 * Class OrganizationFilter
 *
 * @package Src\SQLFilter
 */
class OrganizationFilter extends SQLFilter
{
		/**
		 * @inheritDoc
		 */
		public function addFilterConstraint(ClassMetadata $targetEntity, $targetTableAlias)
		{
				// Check if the entity implements the LocalAware interface
				if (!$targetEntity->reflClass->implementsInterface(OrganizationInterface::class)) {
						return "";
				}

				if (!$this->hasParameter("organization_id")) {
						throw new LogicException("Further logic assumes that the parameter must be!");
				}

				return sprintf('%s.organization_id = %s', $targetTableAlias, $this->getParameter("organization_id"));
		}

}