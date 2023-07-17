<?php

namespace App\Normalizer;

use App\Entity\Country;
use Symfony\Component\Serializer\Normalizer\CacheableSupportsMethodInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class CountryNormalizer.
 */
class CountryNormalizer implements NormalizerInterface, CacheableSupportsMethodInterface
{
    /**
     * @param Country $object
     */
    public function normalize($object, string $format = null, array $context = []): ?array
    {
        return [
            'id' => $object->getId(),
            'name' => $object->getName(),
            'full_name' => $object->getFullName(),
            'code' => $object->getCode(),
        ];
    }

    /**
     * @param mixed $data
     */
    public function supportsNormalization($data, string $format = null, array $context = []): bool
    {
        return $data instanceof Country;
    }

    public function hasCacheableSupportsMethod(): bool
    {
        return true;
    }
}
