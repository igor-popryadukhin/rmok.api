<?php

namespace App\Normalizer;

use App\Entity\Notification;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class NotificationNormalizer.
 */
class NotificationNormalizer implements NormalizerInterface
{
    /**
     * @param Notification $object
     */
    public function normalize($object, string $format = null, array $context = []): array
    {
        return [
            'id' => $object->getId(),
            'message' => $object->getMessage(),
            'owner' => [
                'id' => $object->getOwner()->getId(),
                'full_name' => $object->getOwner()->getFullName(),
                'first_name' => $object->getOwner()->getFirstName(),
                'last_name' => $object->getOwner()->getLastName(),
                'middle_name' => $object->getOwner()->getMiddleName(),
            ],
            'priority' => $object->getPriority(),
            'url' => $object->getUrl(),
            'icon' => $object->getIcon(),
            'created_at' => $object->getCreatedAt(true),
            'link_type' => $object->getLinkType(),
        ];
    }

    /**
     * @param mixed $data
     */
    public function supportsNormalization($data, string $format = null, array $context = []): bool
    {
        return $data instanceof Notification;
    }
}
