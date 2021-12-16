<?php


namespace App\Normalizer;


use DateTime;
use Doctrine\ORM\PersistentCollection;
use Exception;
use App\Entity\ContactIntegration;
use App\Entity\Organization;
use App\Entity\Project;
use App\Entity\User;
use App\Entity\UserGroup;
use App\Entity\UserPBXConfig;
use App\Entity\UserRole;
use Symfony\Component\Serializer\Normalizer\CacheableSupportsMethodInterface;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;

/**
 *
 */
class ContactIntegrationNormalizer implements ContextAwareNormalizerInterface, CacheableSupportsMethodInterface
{

    private ObjectNormalizer $normalizer;

    /**
     * RoleNormalizer constructor.
     *
     * @param ObjectNormalizer $normalizer
     */
    public function __construct(ObjectNormalizer $normalizer)
    {
        $this->normalizer = $normalizer;
    }

    /**
     * @param ContactIntegration $object
     * @param string|null        $format
     * @param array              $context
     *
     * @return array|null
     */
    public function normalize($object, string $format = null, array $context = []): ?array
    {
        $normalized = [
            "id" => $object->getId(),
            "user_id" => $object->getUser()->getId(),
            "user_name" => sprintf("%s %s", $object->getUser()->getFirstName(), $object->getUser()->getLastName()),
            "user_is_deleted" => $object->getUser()->isDeletedAt(),
            "project_id" => $object->getProject()->getId(),
            "project_name" => $object->getProject()->getName(),
            "is_active" => $object->isActive(),
            "limit" => $object->getLimitContact()
        ];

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
        return $data instanceof ContactIntegration;
    }

    /**
     * @return bool
     */
    public function hasCacheableSupportsMethod(): bool
    {
        return true;
    }
}