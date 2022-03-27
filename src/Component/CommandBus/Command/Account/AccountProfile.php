<?php

namespace App\Component\CommandBus\Command\Account;

use App\Component\CommandBus as CommandBus;
use App\Entity as Entity;
use App\Service\TasksService;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Criteria;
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
    public function __construct(private TasksService $tasksService)
    {
    }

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
     * @param Entity\User $user
     * @param string|null $format
     * @param array       $context
     *
     * @return array|null
     */
    private function normalize(Entity\User $user): ?array
    {
        $normalized = [
            "id" => $user->getId(),
            "uuid" => $user->getUuid(),
            "first_name" => $user->getFirstName(),
            "last_name" => $user->getLastName(),
            "middle_name" => $user->getMiddleName(),
            "full_name" => $user->getFullName(),
            "userpic" => $user->getUserpic(),
            "gender" => $user->getGender(),
            "abbreviation" => $user->getAbbreviation(),
            "login" => $user->getLogin(),
            "email" => $user->getEmail(),
            "phone" => $user->getPhone(),
            "is_super_admin" => $user->isSuperAdmin(),
            "status" => $user->getStatus(),
            "online" => $user->isOnline(),
            "busy" => $user->isBusy(),
            "contacts_count" => $user->getContactsCount(),
            "is_locked" => $user->getLockedAt() instanceof DateTime,
            "last_login" => $user->getLastLogin(true),
            "last_activity_at" => $user->getLastActivityAt(),
            "schedule_available" => (bool)$user->getSchedule(),      // True = Расписание установлено
            "schedule" => $user->getSchedule(),      // True = Расписание установлено
            "roles" => $user->getRoles()
        ];

        $normalized["tz"] = null;
        if ($user->getTimezone() instanceof Entity\TimeZone) {
            $normalized["tz"] = [
                "id" => $user->getTimezone()->getId(),
                "name" => $user->getTimezone()->getName(),
                "name_local" => $user->getTimezone()->getNameLocal(),
                "offset_string" => $user->getTimezone()->getOffsetString(),
                "offset_summer" => $user->getTimezone()->getOffsetSummer(),
                "offset_winter" => $user->getTimezone()->getOffsetWinter(),
            ];
        }

        $normalized["created_at"] = null;
        if ($user->getCreatedAt() instanceof DateTime) {
            $normalized["created_at"] = $user->getCreatedAt()->getTimestamp();
        }

        // Проект
        $normalized["project"] = null;
        if ($user->getProject() instanceof Entity\Project) {
            $normalized["project"] = [
                "id" => $user->getProject()->getId(),
                "name" => $user->getProject()->getName(),
                "description" => $user->getProject()->getDescription(),
                "statuses" => $user->getProject()
                    ->getStatuses()->map(fn(Entity\Status $status) => [
                        "id" => $status->getId(),
                        "name" => $status->getName()
                    ]),
                "created_at" => $user->getProject()->getCreatedAt()
            ];
        }

        // Проекты
        $normalized["projects"] = null;
        if ($user->getProjects() instanceof PersistentCollection) {
            $normalized["projects"] = $user->getProjects()->map(function (Entity\Project $project) {
                return [
                    "id" => $project->getId(),
                    "name" => $project->getName(),
                    "description" => $project->getDescription(),
                    "created_at" => $project->getCreatedAt()
                ];
            });
        }

        // Количество открытых задач
        $normalized["tasks_pending_number"] = $this->tasksService->count(
            user_id: $this->getUser()->getId(),
            project_id: $this->getUser()->getProject()?->getId() ?? 0,
            state: "pending"
        );

        // Страна
        $normalized["country"] = null;
        if ($user->getCountry() instanceof Entity\Country) {
            $normalized["country"] = [
                "id" => $user->getCountry()->getId(),
                "name" => $user->getCountry()->getName(),
                "full_name" => $user->getCountry()->getFullName(),
                "code" => $user->getCountry()->getCode()
            ];
        }

        // Организация
        $normalized["organization"] = null;
        if ($user->getOrganization() instanceof Entity\Organization) {
            $normalized["organization"] = [
                "id" => $user->getOrganization()->getId(),
                "name" => $user->getOrganization()->getName()
            ];
        }

        // Группа
        $normalized["groups"] = (new ArrayCollection($user->getGroups()->toArray()))
            ->map(function (Entity\UserGroup $item) {
                return [
                    "id" => $item->getId(),
                    "name" => $item->getName()
                ];
            });

        // Роль
        $normalized["role"] = [
            "name" => "Оператор",
            "grants" => array_values($user->getRoles())
        ];

        if ($this->isGranted("ROLE_ADMIN")) {
            $normalized["role"]["name"] = "Администратор";
        } elseif ($this->isGranted("ROLE_CCM")) {
            $normalized["role"]["name"] = "Руководитель Колл-центра";
        } elseif ($this->isGranted("ROLE_TEAM_LEADER")) {
            $normalized["role"]["name"] = "Руководитель группы";
        }

        if ($user->getPbxConfig() instanceof Entity\UserPBXConfig) {
            $normalized["pbx_configuration"]["credentials"] = [
                "schema" => $user->getPbxConfig()->getSchema(),
                "server" => $user->getPbxConfig()->getServer(),
                "port" => $user->getPbxConfig()->getPort(),
                "display_name" => $user->getPbxConfig()->getDisplayName(),
                "login" => $user->getPbxConfig()->getLogin(),
                "password" => $user->getPbxConfig()->getPassword()
            ];
        }

        if ($user->getPbxConfig() instanceof Entity\UserPBXConfig and
            $user->getPbxConfig()->getRtcConfiguration()
        ) {
            $normalized["pbx_configuration"]["rtc_configuration"] = $user->getPbxConfig()->getRtcConfiguration();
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