<?php


namespace App\Normalizer;


use App\Entity\Status;
use App\Entity\StatusGroup;
use App\Entity\User;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\Serializer\Normalizer\CacheableSupportsMethodInterface;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;

/**
 * Class StatusNormalizer
 *
 * @package App\Normalizer
 */
class StatusNormalizer implements ContextAwareNormalizerInterface, CacheableSupportsMethodInterface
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
     * @param Status      $object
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
            "color" => $object->getGroup()->getColor(),
        ];

        if (in_array("group", $context)) {
            $normalized["group"] = null;
            if ($object->getGroup() instanceof StatusGroup) {
                $normalized["group"] = [
                    "id" => $object->getGroup()->getId(),
                    "name" => $object->getGroup()->getName()
                ];
            }
        }

        if (in_array("actions", $context)) {
            $normalized["actions"] = $object->getActions();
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
        return $data instanceof Status;
    }

    public function hasCacheableSupportsMethod(): bool
    {
        return true;
    }
}