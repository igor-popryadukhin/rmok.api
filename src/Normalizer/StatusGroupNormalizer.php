<?php


namespace Src\Normalizer;


use Doctrine\ORM\PersistentCollection;
use Src\Entity\Status;
use Src\Entity\StatusGroup;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\Serializer\Normalizer\CacheableSupportsMethodInterface;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;

/**
 * Class StatusGroupNormalizer
 *
 * @package Src\Normalizer
 */
class StatusGroupNormalizer implements ContextAwareNormalizerInterface, CacheableSupportsMethodInterface
{

    private Security $security;

    /**
     * GroupNormalizer constructor.
     *
     * @param Security $security
     */
    public function __construct(Security $security)
    {
        $this->security = $security;
    }

    /**
     * @param StatusGroup $object
     * @param string|null $format
     * @param array       $context
     *
     * @return array|null
     */
    public function normalize($object, string $format = null, array $context = []): ?array
    {
        $normalized = [
            "id" => $object->getId(),
            "name" => $object->getName(),
            "color" => $object->getColor()
        ];

        // Организация
        if (in_array("group", $context)) {
            $normalized["statuses"] = [];
            if ($object->getStatuses() instanceof PersistentCollection) {
                $normalized["statuses"] = $object->getStatuses()->map(function (Status $status) {
                    return [
                        "id" => $status->getId(),
                        "name" => $status->getName(),
                        "actions" => $status->getActions()
                    ];
                });
            }
        }

        return $normalized;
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
        return $data instanceof StatusGroup;
    }

    public function hasCacheableSupportsMethod(): bool
    {
        return true;
    }
}