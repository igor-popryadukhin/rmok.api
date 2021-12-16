<?php


namespace App\Normalizer;


use Exception;
use App\Entity\Organization;
use App\Entity\User;
use App\Entity\UserGroup;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\Serializer\Normalizer\CacheableSupportsMethodInterface;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;

/**
 * Class GroupNormalizer
 *
 * @package App\Normalizer
 */
class GroupNormalizer implements ContextAwareNormalizerInterface, CacheableSupportsMethodInterface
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
     * @param UserGroup   $object
     * @param string|null $format
     * @param array       $context
     *
     * @return array|null
     */
    public function normalize($object, string $format = null, array $context = []): ?array
    {
        /** @var User $user */
        $user = $this->security->getUser();

        $normalized = [
            "id" => $object->getId(),
            "name" => $object->getName(),
        ];

        // Организация
        if (in_array("organization", $context) and $user->isSuperAdmin()) {
            $normalized["organization"] = null;
            if ($object->getOrganization() instanceof Organization) {
                $normalized["organization"] = [
                    "id" => $object->getOrganization()->getId(),
                    "name" => $object->getOrganization()->getName()
                ];
            }
        }

        if (in_array("responsible", $context)) {
            $normalized["responsible"] = null;
            try {
                if ($object->getTeamLeader() instanceof User) {
                    $normalized["responsible"] = [
                        "id" => $object->getTeamLeader()->getId(),
                        "first_name" => $object->getTeamLeader()->getFirstName(),
                        "last_name" => $object->getTeamLeader()->getLastName(),
                        "middle_name" => $object->getTeamLeader()->getMiddleName()
                    ];
                }
            } catch (Exception $exception) {
                $normalized["responsible"] = null;
            }
        }

        return $normalized;
    }

    public function supportsNormalization($data, string $format = null, array $context = []): bool
    {
        return $data instanceof UserGroup;
    }

    public function hasCacheableSupportsMethod(): bool
    {
        return true;
    }
}