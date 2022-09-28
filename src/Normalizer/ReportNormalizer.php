<?php

namespace App\Normalizer;

use App\Entity;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class UserPBXConfigNormalizer.
 */
class ReportNormalizer implements NormalizerInterface
{
    /**
     * @param Entity\Report $object
     */
    public function normalize($object, string $format = null, array $context = []): ?array
    {
        return [
            'id' => $object->getId(),
            'file' => $object->getFileName(),
            'is_new' => $object->isIsNew(),
            'created_at' => $object->getCreatedAt()->getTimestamp(),
        ];
    }

    /**
     * @param mixed $data
     */
    public function supportsNormalization($data, string $format = null, array $context = []): bool
    {
        return $data instanceof Entity\Report;
    }
}
