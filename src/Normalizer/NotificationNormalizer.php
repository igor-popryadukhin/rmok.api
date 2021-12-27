<?php


namespace App\Normalizer;


use App\Entity\Notification;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;

/**
 * Class NotificationNormalizer
 *
 * @package App\Normalizer
 */
class NotificationNormalizer implements ContextAwareNormalizerInterface
{

    /**
     * @param Notification        $object
     * @param string|null $format
     * @param array       $context
     *
     * @return array
     */
    public function normalize($object, string $format = null, array $context = []): array
    {
        return [
            "id" => $object->getId(),
            "message" => $object->getMessage(),
            "owner" => [
                "id" => $object->getOwner()->getId(),
                "full_name" => $object->getOwner()->getFullName(),
                "first_name" => $object->getOwner()->getFirstName(),
                "last_name" => $object->getOwner()->getLastName(),
                "middle_name" => $object->getOwner()->getMiddleName()
            ],
            "priority" => $object->getPriority(),
            "url" => $object->getUrl(),
            "icon" => $object->getIcon(),
            "created_at" => $object->getCreatedAt(true),
            "link_type" => $object->getLinkType()
        ];
    }

    /**
     * @param mixed       $data
     * @param string|null $format
     * @param array       $context
     *
     * @return bool
     */
    public function supportsNormalization($data, string $format = null, array $context = []): bool
    {
        return $data instanceof Notification;
    }
}
