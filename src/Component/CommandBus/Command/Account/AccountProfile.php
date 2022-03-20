<?php

namespace App\Component\CommandBus\Command\Account;

use App\Component\CommandBus as CommandBus;
use App\Entity as Entity;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\PersistentCollection;

/**
 * Профиль текущего пользователя.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AccountProfile extends CommandBus\AbstractCommand
    implements
    CommandBus\CommandBusHandleInterface
{
    /**
     * @param \App\Component\CommandBus\Input\InputInterface   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     * @throws \App\Exception\Http\ConflictException
     * @throws \App\Exception\Http\InternalServerError
     * @throws \App\Exception\Http\UnauthorizedException
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $output->write($this->normalize($this->getUser()));
    }

    /**
     * @param Entity\User $object
     * @param string|null $format
     * @param array       $context
     *
     * @return array|null
     */
    private function normalize(Entity\User $object): ?array
    {
        $normalized = [
            "id" => $object->getId(),
            "uuid" => $object->getUuid(),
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
            "online" => $object->isOnline(),
            "busy" => $object->isBusy(),
            "contacts_count" => $object->getContactsCount(),
            "is_locked" => $object->getLockedAt() instanceof DateTime,
            "last_login" => $object->getLastLogin(true),
            "last_activity_at" => $object->getLastActivityAt(),
            "schedule_available" => (bool)$object->getSchedule(),      // True = Расписание установлено
            "schedule" => $object->getSchedule(),      // True = Расписание установлено
            "roles" => $object->getRoles()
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
        if ($object->getProject() instanceof Entity\Project) {
            $normalized["project"] = [
                "id" => $object->getProject()->getId(),
                "name" => $object->getProject()->getName(),
                "description" => $object->getProject()->getDescription(),
                "created_at" => $object->getProject()->getCreatedAt()
            ];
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
        $normalized["groups"] = (new ArrayCollection($object->getGroups()->toArray()))
            ->map(function (Entity\UserGroup $item) {
                return [
                    "id" => $item->getId(),
                    "name" => $item->getName()
                ];
            });

        // Роль
        $normalized["role"] = [
            "name" => "Оператор",
            "grants" => array_values($object->getRoles())
        ];

        if ($this->isGranted("ROLE_ADMIN")) {
            $normalized["role"]["name"] = "Администратор";
        } elseif ($this->isGranted("ROLE_CCM")) {
            $normalized["role"]["name"] = "Руководитель Колл-центра";
        } elseif ($this->isGranted("ROLE_TEAM_LEADER")) {
            $normalized["role"]["name"] = "Руководитель группы";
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
            // RTC Параметры по умолчанию.
            $defaultRtcConfiguration = new \stdClass();
            $defaultRtcConfiguration->bundle_policy = "balanced";
            $defaultRtcConfiguration->certificates = [];
            $defaultRtcConfiguration->ice_candidate_pool_size = 0;
            $defaultRtcConfiguration->ice_servers = [];
            $defaultRtcConfiguration->ice_transport_policy = "all";
            $defaultRtcConfiguration->rtcp_mux_policy = "require";
            $defaultRtcConfiguration->candidate_ready_timeout = 0;
            $normalized["pbx_configuration"]["rtc_configuration"] = $defaultRtcConfiguration;
        }

        return $normalized;
    }
}