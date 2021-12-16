<?php


namespace App\Normalizer;


use App\Entity as Entity;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;

/**
 * Class UserPBXConfigNormalizer
 *
 * @package App\Normalizer
 */
class ReportNormalizer implements ContextAwareNormalizerInterface
{
    

    /**
     * @param Entity\Report $object
     * @param string|null   $format
     * @param array         $context
     *
     * @return array|null
     */
    public function normalize($object, string $format = null, array $context = []): ?array
    {

        return [
            "id" => $object->getId(),
            "file" => $object->getFileName(),
            "is_new" => $object->isIsNew(),
            "created_at" => $object->getCreatedAt()->getTimestamp()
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
        return $data instanceof Entity\Report;
    }
}