<?php

namespace App\Normalizer;

use App\Entity\Status;
use App\Entity\StatusGroup;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\Serializer\Normalizer\CacheableSupportsMethodInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class StatusNormalizer.
 */
class StatusNormalizer implements NormalizerInterface, CacheableSupportsMethodInterface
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
     * @param Status $object
     */
    public function normalize($object, string $format = null, array $context = []): ?array
    {
        $normalized = [
            'id' => $object->getId(),
            'name' => $object->getName(),
            'color' => $object->getGroup()->getColor(),
        ];

        if (in_array('group', $context)) {
            $normalized['group'] = null;
            if ($object->getGroup() instanceof StatusGroup) {
                $normalized['group'] = [
                    'id' => $object->getGroup()->getId(),
                    'name' => $object->getGroup()->getName(),
                ];
            }
        }

        if (in_array('actions', $context)) {
            $normalized['actions'] = $object->getActions();
        }

        return $normalized;
    }

    /**
     * @param mixed $data
     */
    public function supportsNormalization($data, string $format = null, array $context = []): bool
    {
        return $data instanceof Status;
    }

    public function hasCacheableSupportsMethod(): bool
    {
        return true;
    }
}
