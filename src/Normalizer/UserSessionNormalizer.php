<?php

namespace App\Normalizer;

use App\Entity;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class UserSessionNormalizer implements NormalizerInterface
{
    /**
     * @param $data
     */
    public function supportsNormalization($data, string $format = null, array $context = []): bool
    {
        return $data instanceof Entity\UserSession;
    }

    /**
     * @param Entity\UserSession $object
     */
    public function normalize($object, string $format = null, array $context = []): array
    {
        return [
            'id' => $object->getId(),
            'ip' => $object->getIp(),
            'user_agent' => $object->getUserAgent(),
            'browser' => [
                'name' => $object->getBrowserName(),
                'version' => $object->getBrowserVersion(),
            ],
            'os' => [
                'name' => $object->getOsName(),
                'version' => $object->getOsVersion(),
            ],
            'created_at' => $object->getCreatedAt()->getTimestamp(),
        ];
    }
}
