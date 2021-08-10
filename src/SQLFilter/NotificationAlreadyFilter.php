<?php


namespace Src\SQLFilter;

use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Filter\SQLFilter;
use Src\Entity\NotificationFilterableInterface;

/**
 * Class NotificationAlreadyFilter
 *
 * @package Src\SQLFilter
 */
class NotificationAlreadyFilter extends SQLFilter
{
    /**
     * @inheritDoc
     */
    public function addFilterConstraint(ClassMetadata $targetEntity, $targetTableAlias)
    {
        // Check if the entity implements the LocalAware interface
        if (!$targetEntity->reflClass->implementsInterface(NotificationFilterableInterface::class)) {
            return "";
        }

        return sprintf('%s.already = 0', $targetTableAlias);
    }

}
