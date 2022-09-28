<?php

namespace App\Normalizer;

use App\Entity\UserPBXConfig;
use Symfony\Component\Serializer\Normalizer\CacheableSupportsMethodInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class UserPBXConfigNormalizer.
 */
class UserPBXConfigNormalizer implements NormalizerInterface, CacheableSupportsMethodInterface
{
    /**
     * @param UserPBXConfig $object
     */
    public function normalize($object, string $format = null, array $context = []): ?array
    {
        return [
            'display_name' => $object->getDisplayName(),
            'login' => $object->getLogin(),
            'password' => $object->getPassword(),
            'server' => $object->getServer(),
            'port' => $object->getPort(),
        ];
    }

    /**
     * @param mixed $data
     */
    public function supportsNormalization($data, string $format = null, array $context = []): bool
    {
        return $data instanceof UserPBXConfig;
    }

    public function hasCacheableSupportsMethod(): bool
    {
        return true;
    }
}
