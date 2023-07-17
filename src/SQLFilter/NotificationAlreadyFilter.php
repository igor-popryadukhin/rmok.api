<?php

namespace App\SQLFilter;

use App\Entity\NotificationAlreadyInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Filter\SQLFilter;

/**
 * Class NotificationFilter.
 */
class NotificationAlreadyFilter extends SQLFilter
{
    /**
     * {@inheritDoc}
     */
    public function addFilterConstraint(ClassMetadata $targetEntity, $targetTableAlias): string
    {
        if (!$targetEntity->reflClass->implementsInterface(NotificationAlreadyInterface::class)) {
            return '';
        }

        return ''; // sprintf('%s.already = 0', $targetTableAlias);
    }
}
