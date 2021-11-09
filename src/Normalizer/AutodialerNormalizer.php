<?php

namespace Src\Normalizer;

use Src\Entity\AutodialerParams;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerNormalizer implements ContextAwareNormalizerInterface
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
        return $data instanceof AutodialerParams;
    }

    /**
     * @param AutodialerParams $object
     * @param string|null      $format
     * @param array            $context
     *
     * @return array
     */
    public function normalize($object, string $format = null, array $context = [])
    {
        $normalized = [
            "id" => $object->getId(),
            "name" => $object->getName(),
            "status" => $object->getStatus(),
        ];

        return $normalized;
    }
}