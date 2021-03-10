<?php


namespace Src\SQLFilter;

use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Filter\SQLFilter;
use LogicException;
use Src\Entity\OrganizationFilterableInterface;
use Src\Entity\UserIsLockedFilterableInterface;

/**
 * Class UserIsLockedFilter
 *
 * @package Src\SQLFilter
 */
class UserIsLockedFilter extends SQLFilter
{
		/**
		 * @inheritDoc
		 */
		public function addFilterConstraint(ClassMetadata $targetEntity, $targetTableAlias)
		{
				// Check if the entity implements the LocalAware interface
				if (!$targetEntity->reflClass->implementsInterface(UserIsLockedFilterableInterface::class)) {
						return "";
				}

				return sprintf('%s.is_locked = %s', $targetTableAlias, $this->getParameter("is_locked"));
		}

}
