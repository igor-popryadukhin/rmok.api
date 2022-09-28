<?php

namespace App\Normalizer;

use App\Entity\Status;
use App\Entity\StatusGroup;
use Doctrine\ORM\PersistentCollection;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\Serializer\Normalizer\CacheableSupportsMethodInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class StatusGroupNormalizer.
 */
class StatusGroupNormalizer implements NormalizerInterface, CacheableSupportsMethodInterface
{
    private Security $security;

    /**
     * GroupNormalizer constructor.
     */
    public function __construct(Security $security)
    {
        $this->security = $security;
    }

    /**
     * @param StatusGroup $object
     */
    public function normalize($object, string $format = null, array $context = []): ?array
    {
        $normalized = [
            'id' => $object->getId(),
            'name' => $object->getName(),
            'color' => $object->getColor(),
        ];

        if ($object->getStatuses() instanceof PersistentCollection) {
            $normalized['children'] = $object->getStatuses()->map(function (Status $status) {
                return [
                    'id' => $status->getId(),
                    'name' => $status->getName(),
                    'actions' => $status->getActions(),
                ];
            });
        }

        return $normalized;
    }

    /**
     * @param mixed $data
     */
    public function supportsNormalization($data, string $format = null, array $context = []): bool
    {
        return $data instanceof StatusGroup;
    }

    public function hasCacheableSupportsMethod(): bool
    {
        return true;
    }
}
