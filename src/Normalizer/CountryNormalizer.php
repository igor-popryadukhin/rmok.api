<?php


namespace Src\Normalizer;

use Src\Entity\Country;
use Symfony\Component\Serializer\Normalizer\CacheableSupportsMethodInterface;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;

/**
 * Class CountryNormalizer
 *
 * @package Src\Normalizer
 */
class CountryNormalizer implements ContextAwareNormalizerInterface, CacheableSupportsMethodInterface
{

    /**
     * @param Country     $object
     * @param string|null $format
     * @param array       $context
     *
     * @return array|null
     */
    public function normalize($object, string $format = null, array $context = []): ?array
    {
        return [
            "id" => $object->getId(),
            "name" => $object->getName(),
            "full_name" => $object->getFullName(),
            "code" => $object->getCode(),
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
        return $data instanceof Country;
    }

    /**
     * @return bool
     */
    public function hasCacheableSupportsMethod(): bool
    {
        return true;
    }

}
