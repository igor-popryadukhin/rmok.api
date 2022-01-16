<?php


namespace App\Normalizer;


use App\Entity as Entity;
use App\Repository\SystemPermissionRepository;
use DateTime;
use Doctrine\ORM\PersistentCollection;
use Exception;
use stdClass;
use Symfony\Component\Serializer\Normalizer\CacheableSupportsMethodInterface;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;

/**
 * Class UserNormalizer
 *
 * @package App\Normalizer
 */
class UserNormalizer implements ContextAwareNormalizerInterface, CacheableSupportsMethodInterface
{

    private ?object $defaultRtcConfiguration;

    /**
     * RoleNormalizer constructor.
     *
     * @param \App\Repository\SystemPermissionRepository $systemPermissionRepository
     */
    public function __construct(
        private SystemPermissionRepository $systemPermissionRepository
    )
    {
        // RTC Параметры по умолчанию.
        $this->defaultRtcConfiguration = new stdClass();
        $this->defaultRtcConfiguration->bundle_policy = "balanced";
        $this->defaultRtcConfiguration->certificates = [];
        $this->defaultRtcConfiguration->ice_candidate_pool_size = 0;
        $this->defaultRtcConfiguration->ice_servers = [];
        $this->defaultRtcConfiguration->ice_transport_policy = "all";
        $this->defaultRtcConfiguration->rtcp_mux_policy = "require";
        $this->defaultRtcConfiguration->candidate_ready_timeout = 0;
    }

    /**
     * @param Entity\User $object
     * @param string|null $format
     * @param array       $context
     *
     * @return array|null
     */
    public function normalize($object, string $format = null, array $context = []): ?array
    {

        $normalized = [
            "id" => $object->getId(),
            "first_name" => $object->getFirstName(),
            "last_name" => $object->getLastName(),
            "middle_name" => $object->getMiddleName(),
            "full_name" => $object->getFullName(),
            "userpic" => $object->getUserpic(),
            "gender" => $object->getGender(),
            "abbreviation" => $object->getAbbreviation(),
            "login" => $object->getLogin(),
            "email" => $object->getEmail(),
            "phone" => $object->getPhone(),
            "is_super_admin" => $object->isSuperAdmin(),
            "status" => $object->getStatus(),
            "mode" => $object->getMode(),
            "online" => $object->isOnline(),
            "busy" => $object->isBusy(),
            "contacts_count" => $object->getContactsCount(),
            "is_locked" => $object->getLockedAt() instanceof DateTime,
            "last_login" => $object->getLastLogin(true),
            "last_activity_at" => $object->getLastActivityAt(true),
            "schedule_available" => (bool)$object->getSchedule(),      // True = Расписание установлено
            "schedule" => $object->getSchedule(),      // True = Расписание установлено
            "roles" => $object->getRoles(),
            "permissions" => $this->permissionsMapping($object)
        ];

        $normalized["tz"] = null;
        if ($object->getTimezone() instanceof Entity\TimeZone) {
            $normalized["tz"] = [
                "id" => $object->getTimezone()->getId(),
                "name" => $object->getTimezone()->getName(),
                "name_local" => $object->getTimezone()->getNameLocal(),
                "offset_string" => $object->getTimezone()->getOffsetString(),
                "offset_summer" => $object->getTimezone()->getOffsetSummer(),
                "offset_winter" => $object->getTimezone()->getOffsetWinter(),
            ];
        }

        $normalized["created_at"] = null;
        if ($object->getCreatedAt() instanceof DateTime) {
            $normalized["created_at"] = $object->getCreatedAt()->getTimestamp();
        }

        // Проект
        $normalized["project"] = null;
        try {
            if ($object->getProject() instanceof Entity\Project) {
                $normalized["project"] = [
                    "id" => $object->getProject()->getId(),
                    "name" => $object->getProject()->getName(),
                    "description" => $object->getProject()->getDescription(),
                    "created_at" => $object->getProject()->getCreatedAt()
                ];
            }
        } catch (Exception $exception) {
            $normalized["project"] = null;
        }

        // Проекты
        $normalized["projects"] = null;
        if ($object->getProjects() instanceof PersistentCollection) {
            $normalized["projects"] = $object->getProjects()->map(function (Entity\Project $project) {
                return [
                    "id" => $project->getId(),
                    "name" => $project->getName(),
                    "description" => $project->getDescription(),
                    "created_at" => $project->getCreatedAt()
                ];
            });
        }

        // Страна
        $normalized["country"] = null;
        if ($object->getCountry() instanceof Entity\Country) {
            $normalized["country"] = [
                "id" => $object->getCountry()->getId(),
                "name" => $object->getCountry()->getName(),
                "full_name" => $object->getCountry()->getFullName(),
                "code" => $object->getCountry()->getCode()
            ];
        }
        // Организация
        $normalized["organization"] = null;
        if ($object->getOrganization() instanceof Entity\Organization) {
            $normalized["organization"] = [
                "id" => $object->getOrganization()->getId(),
                "name" => $object->getOrganization()->getName()
            ];
        }

        // Группа
        $normalized["group"] = null;
        try {
            if ($object->getGroup() instanceof Entity\UserGroup) {
                $normalized["group"] = [
                    "id" => $object->getGroup()->getId(),
                    "name" => $object->getGroup()->getName()
                ];
            }
        } catch (Exception $exception) {
            $normalized["group"] = null;
        }

        // Роль
        if ($object->getRole() instanceof Entity\Role) {
            $normalized["role"] = [
                "id" => $object->getRole()->getId(),
                "name" => $object->getRole()->getName()
            ];
        }

        if ($object->getPbxConfig() instanceof Entity\UserPBXConfig) {
            $normalized["pbx_configuration"]["credentials"] = [
                "schema" => $object->getPbxConfig()->getSchema(),
                "server" => $object->getPbxConfig()->getServer(),
                "port" => $object->getPbxConfig()->getPort(),
                "display_name" => $object->getPbxConfig()->getDisplayName(),
                "login" => $object->getPbxConfig()->getLogin(),
                "password" => $object->getPbxConfig()->getPassword()
            ];
        }

        if ($object->getPbxConfig() instanceof Entity\UserPBXConfig and
            $object->getPbxConfig()->getRtcConfiguration()
        ) {
            $normalized["pbx_configuration"]["rtc_configuration"] = $object->getPbxConfig()->getRtcConfiguration();
        } else {
            $normalized["pbx_configuration"]["rtc_configuration"] = $this->defaultRtcConfiguration;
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
        return $data instanceof Entity\User;
    }

    public function hasCacheableSupportsMethod(): bool
    {
        return true;
    }

    /**
     * @param \App\Entity\User $user
     *
     * @return array
     */
    private function permissionsMapping(Entity\User $user): array
    {
        $systemPermissions = $this->systemPermissionRepository->findAll();

        $rolePermissions = array_map(
            fn(Entity\RolePermission $permission) => $permission->getId(),
            $user->getRole()->getPermissions()->toArray()
        );

        $normalized = [];

        foreach ($systemPermissions as $systemPermission) {
            $normalized[] = [
                "id" => $systemPermission->getId(),
                "name" => $systemPermission->getName(),
                "granted" => in_array($systemPermission->getId(), $rolePermissions)
            ];
        }

        return $normalized;
    }
}