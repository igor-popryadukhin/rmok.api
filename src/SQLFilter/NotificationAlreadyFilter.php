<?php


namespace App\SQLFilter;

use App\Entity\NotificationAlreadyInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Filter\SQLFilter;

/**
 * Class NotificationFilter
 *
 * @package App\SQLFilter
 */
class NotificationAlreadyFilter extends SQLFilter
{
    /**
     * @inheritDoc
     */
    public function addFilterConstraint(ClassMetadata $targetEntity, $targetTableAlias)
    {
        if (!$targetEntity->reflClass->implementsInterface(NotificationAlreadyInterface::class)) {
            return "";
        }

        return sprintf('%s.already = 0', $targetTableAlias);
    }

}
