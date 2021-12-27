<?php


namespace App\Normalizer;


use App\Entity as Entity;
use App\Repository\HandbookPermissionRepository;
use Symfony\Component\Serializer\Normalizer\CacheableSupportsMethodInterface;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;

/**
 * Class RoleNormalizer
 *
 * @package App\Normalizer
 */
class RoleNormalizer implements ContextAwareNormalizerInterface, CacheableSupportsMethodInterface
{
    /**
     * RoleNormalizer constructor.
     *
     * @param \App\Repository\HandbookPermissionRepository $handbookPermissionRepository
     */
    public function __construct(
        private HandbookPermissionRepository $handbookPermissionRepository
    )
    {}

    /**
     * @param Entity\Role $object
     * @param string|null $format
     * @param array       $context
     *
     * @return array
     */
    public function normalize($object, string $format = null, array $context = []): array
    {
        $normalized = [
            "id" => $object->getId(),
            "name" => $object->getName()
        ];

        if (in_array("permissions", $context)) {
            $normalized["permissions"] = $this->mapping($object);
        }

        return $normalized;
    }

    /**
     * @param             $data
     * @param string|null $format
     * @param array       $context
     *
     * @return bool
     */
    public function supportsNormalization($data, string $format = null, array $context = []): bool
    {
        return $data instanceof Entity\Role;
    }

    public function hasCacheableSupportsMethod(): bool
    {
        return true;
    }

    /**
     * @param \App\Entity\Role $role
     *
     * @return array
     */
    private function mapping(Entity\Role $role): array
    {
        // Справочник констант разрешений
        $handbookPermissions = $this->handbookPermissionRepository->findAll();

        $rolePermissions = $role->getPermissions()
            ->map(function (Entity\RolePermission $permission) {
                return $permission->getId();
            });

        $normalized = [];

        foreach ($handbookPermissions as $handbookPermission) {
            $normalized[] = [
                "id" => $handbookPermission->getId(),
                "name" => $handbookPermission->getName(),
                "granted" => $rolePermissions->contains($handbookPermission->getId())
            ];
        }

        return $normalized;
    }
}