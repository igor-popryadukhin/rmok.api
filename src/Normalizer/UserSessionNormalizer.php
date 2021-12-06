<?php

namespace Src\Normalizer;

use Src\Entity as Entity;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class UserSessionNormalizer implements ContextAwareNormalizerInterface
{
    /**
     * @param             $data
     * @param string|null $format
     * @param array       $context
     *
     * @return bool
     */
    public function supportsNormalization($data, string $format = null, array $context = [])
    {
        return $data instanceof Entity\UserSession;
    }

    /**
     * @param Entity\UserSession $object
     * @param string|null        $format
     * @param array              $context
     *
     * @return array
     */
    public function normalize($object, string $format = null, array $context = []): array
    {
        return [
            "id" => $object->getId(),
            "ip" => $object->getIp(),
            "user_agent" => $object->getUserAgent(),
            "browser" => [
                "name" => $object->getBrowserName(),
                "version" => $object->getBrowserVersion()
            ],
            "os" => [
                "name" => $object->getOsName(),
                "version" => $object->getOsVersion()
            ],
            "created_at" => $object->getCreatedAt()->getTimestamp(),
        ];
    }
}