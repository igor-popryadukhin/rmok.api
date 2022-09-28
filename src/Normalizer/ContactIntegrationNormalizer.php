<?php

namespace App\Normalizer;

use App\Entity\ContactIntegration;
use Symfony\Component\Serializer\Normalizer\CacheableSupportsMethodInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;

class ContactIntegrationNormalizer implements NormalizerInterface, CacheableSupportsMethodInterface
{
    private ObjectNormalizer $normalizer;

    /**
     * RoleNormalizer constructor.
     */
    public function __construct(ObjectNormalizer $normalizer)
    {
        $this->normalizer = $normalizer;
    }

    /**
     * @param ContactIntegration $object
     */
    public function normalize($object, string $format = null, array $context = []): ?array
    {
        $normalized = [
            'id' => $object->getId(),
            'user_id' => $object->getUser()->getId(),
            'user_name' => sprintf('%s %s', $object->getUser()->getFirstName(), $object->getUser()->getLastName()),
            'user_is_deleted' => $object->getUser()->isDeletedAt(),
            'project_id' => $object->getProject()->getId(),
            'project_name' => $object->getProject()->getName(),
            'is_active' => $object->isActive(),
            'limit' => $object->getLimitContact(),
        ];

        return $normalized;
    }

    /**
     * @param mixed $data
     */
    public function supportsNormalization($data, string $format = null, array $context = []): bool
    {
        return $data instanceof ContactIntegration;
    }

    public function hasCacheableSupportsMethod(): bool
    {
        return true;
    }
}
