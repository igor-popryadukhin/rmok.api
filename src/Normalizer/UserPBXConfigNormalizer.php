<?php


namespace Src\Normalizer;


use Src\Entity\UserPBXConfig;
use Symfony\Component\Serializer\Normalizer\CacheableSupportsMethodInterface;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;

/**
 * Class UserPBXConfigNormalizer
 *
 * @package Src\Normalizer
 */
class UserPBXConfigNormalizer implements ContextAwareNormalizerInterface, CacheableSupportsMethodInterface
{
    

    /**
     * @param UserPBXConfig $object
     * @param string|null   $format
     * @param array         $context
     *
     * @return array|null
     */
    public function normalize($object, string $format = null, array $context = []): ?array
    {

        return [
            "display_name" => $object->getDisplayName(),
            "login" => $object->getLogin(),
            "password" => $object->getPassword(),
            "server" => $object->getServer(),
            "port" => $object->getPort(),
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
        return $data instanceof UserPBXConfig;
    }

    public function hasCacheableSupportsMethod(): bool
    {
        return true;
    }
}