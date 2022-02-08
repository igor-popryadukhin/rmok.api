<?php

namespace App\Component\CommandBus\Command\User;
use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use App\Exception\Http\AccessDeniedException;
use App\Exception\Http\InternalServerError;
use App\Exception\Http\NotFoundException;
use App\Service\SSEPublisherService;
use DateTimeZone;
use Doctrine\Common\Collections\ArrayCollection;
use stdClass;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Редактирует информацию пользователя.
 *
 * UserEdit
 */
class UserEdit
    extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusValidator
{
    /**
     * @param \App\Service\SSEPublisherService $SSEPublisher
     */
    public function __construct(
        private SSEPublisherService $SSEPublisher
    )
    {}

    /**
     *
     * @param InputInterface $input
     *
     * @return void
     * @throws \App\Exception\Http\BadRequestException
     */
    public function validate(InputInterface $input): void
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "user_id" => [
                        new Assert\Required(),
                        new Assert\Positive()
                    ],
                    "first_name" => [
                        new Assert\Optional([
                            new Assert\NotBlank(),
                            new Assert\Length(["min" => 1, "max" => 255])
                        ])
                    ],
                    "last_name" => [
                        new Assert\Optional([
                            new Assert\NotBlank(),
                            new Assert\Length(["min" => 1, "max" => 255])
                        ])
                    ],
                    "middle_name" => [
                        new Assert\Optional([
                            new Assert\Length(["max" => 255])
                        ])
                    ],
                    "login" => [
                        new Assert\Optional([
                            new Assert\Length(["max" => 255])
                        ])
                    ],
                    "project_ids" => [
                        new Assert\Optional([
                            new Assert\Type("array")
                        ])
                    ],
                    "project_id" => [
                        new Assert\Optional([
                            new Assert\Positive()
                        ])
                    ],
                    "group_ids" => [
                        new Assert\Optional([
                            new Assert\Type("array")
                        ])
                    ],
                    "country_id" => [
                        new Assert\Optional([
                            new Assert\Positive()
                        ])
                    ],
                    "phone" => [
                        new Assert\Optional([])
                    ],
                    "email" => [
                        new Assert\Optional([
                            new Assert\Email()
                        ])
                    ],
                    "role_id" => [
                        new Assert\Optional([
                            new Assert\Positive()
                        ])
                    ],
                    "permissions" => [
                        new Assert\Optional()
                    ],
                    "pbx_configuration" => [
                        new Assert\Optional([
                            new Assert\Collection([
                                "rtc_configuration" => [
                                    new Assert\Optional([
                                        new Assert\Collection([
                                            "fields" => [
                                                "bundle_policy" => [
                                                    new Assert\Optional([
                                                        new Assert\Choice([
                                                            "multiple" => false,
                                                            "choices" => [
                                                                "balanced",
                                                                "max-bundle",
                                                                "max-compat"
                                                            ]
                                                        ])
                                                    ])
                                                ],
                                                "rtcp_mux_policy" => [
                                                    new Assert\Optional([
                                                        new Assert\Choice([
                                                            "multiple" => false,
                                                            "choices" => [
                                                                null,
                                                                "require"
                                                            ]
                                                        ])
                                                    ])
                                                ],
                                                "ice_servers" => [
                                                    new Assert\Optional([
                                                        new Assert\All([
                                                            new Assert\Collection([
                                                                "fields" => [
                                                                    "username" => [
                                                                        new Assert\Optional([])
                                                                    ],
                                                                    "credential" => [
                                                                        new Assert\Optional([])
                                                                    ],
                                                                    "credential_type" => [
                                                                        new Assert\Optional([
                                                                            new Assert\Choice([
                                                                                "multiple" => false,
                                                                                "choices" => ["password"]
                                                                            ])
                                                                        ])
                                                                    ],
                                                                    "urls" => [
                                                                        new Assert\All(
                                                                            new Assert\Regex([
                                                                                "pattern" => "/(stun|turn|turns)\:((?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9][a-z0-9-]{0,61}[a-z0-9])(?::(\d+)){0,9}/i"
                                                                            ])
                                                                        )
                                                                    ]
                                                                ]
                                                            ])
                                                        ])
                                                    ])
                                                ],
                                                "ice_transport_policy" => [
                                                    new Assert\Choice([
                                                        "multiple" => false,
                                                        "choices" => [
                                                            "all",
                                                            "relay"
                                                        ]
                                                    ])
                                                ],
                                                "ice_candidate_pool_size" => [
                                                    new Assert\Optional([
                                                        new Assert\PositiveOrZero()
                                                    ])
                                                ],
                                                "certificates" => [
                                                    new Assert\Optional([])
                                                ],
                                                "candidate_ready_timeout" => [
                                                    new Assert\Optional([
                                                        new Assert\PositiveOrZero()
                                                    ])
                                                ],
                                            ]
                                        ])
                                    ])
                                ],

                                "credentials" => [
                                    new Assert\Optional([
                                        new Assert\Collection([
                                            "fields" => [
                                                "display_name" => [
                                                    new Assert\Optional([
                                                        new Assert\Length(["max" => 10])
                                                    ])
                                                ],
                                                "login" => [
                                                    new Assert\Required(),
                                                    new Assert\Length(["max" => 255])
                                                ],
                                                "password" => [
                                                    new Assert\Required(),
                                                    new Assert\Optional([
                                                        new Assert\Length(["max" => 255])
                                                    ])
                                                ],
                                                "schema" => [
                                                    new Assert\Required(),
                                                    new Assert\Choice([
                                                        "multiple" => false,
                                                        "choices" => [
                                                            "ws",
                                                            "wss",
                                                            "http",
                                                            "https",
                                                        ]
                                                    ])
                                                ],
                                                "server" => [
                                                    new Assert\Required()
                                                ],
                                                "port" => [
                                                    new Assert\Required(),
                                                    new Assert\Positive()
                                                ]
                                            ]
                                        ])
                                    ])
                                ],


                            ])
                        ])
                    ],
                    "tz" => [
                        new Assert\Optional([
                            new Assert\Choice([
                                "multiple" => false,
                                "choices" => DateTimeZone::listIdentifiers()
                            ])
                        ])
                    ],

                    "schedule" => [
                        new Assert\Optional()
                    ],
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }

    /**
     * @param InputInterface                                   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @throws \App\Exception\Http\InternalServerError
     * @throws \App\Exception\Http\NotFoundException
     * @throws \App\Exception\Http\AccessDeniedException
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $userRepository = $this->getRepository(Entity\User::class);
        $tzRepository = $this->getRepository(Entity\TimeZone::class);

        $targetUser = $userRepository->find($input->getParameter("user_id"));

        if (!$targetUser instanceof Entity\User) {
            throw new NotFoundException("User not found.");
        }

        $targetUser->setLogin($input->getParameter("login", $targetUser->getLogin()));

        if ($input->hasParameter("password")) {
            $targetUser->setPassword(password_hash($input->getParameter("password"), PASSWORD_BCRYPT));
        }

        $targetUser->setFirstName($input->getParameter("first_name", $targetUser->getFirstName()));
        $targetUser->setLastName($input->getParameter("last_name", $targetUser->getLastName()));
        $targetUser->setMiddleName($input->getParameter("middle_name", $targetUser->getMiddleName()));
        $targetUser->setEmail($input->getParameter("email", $targetUser->getEmail()));
        $targetUser->setPhone($input->getParameter("phone", $targetUser->getPhone()));

        if ($input->hasParameter("tz")) {
            $timeZone = $tzRepository->findOneBy(["name" => $input->getParameter("tz", "Europe/Moscow")]);
            if ($timeZone instanceof Entity\TimeZone) {
                $targetUser->setTimezone($timeZone);
            }
        }

        // идентификатор страны пользователя.
        if ($input->hasParameter("country_id")) {
            $country = $this->getRepository(Entity\Country::class)->find(($input->getParameter("country_id")));

            if (!$country instanceof Entity\Country) {
                throw new InternalServerError("Country unavailable");
            }

            $targetUser->setCountry($country);
        }

        // Role
        if ($input->hasParameter("role_id")) {
            $role = $this->getRepository(Entity\Role::class)->find($input->getParameter("role_id"));

            if (!$role instanceof Entity\Role) {
                throw new InternalServerError("Role unavailable");
            }

            $targetUser->setRole($role);
        }

        // Project
        if ($input->hasParameter("project_id")) {
            $project = $this->getRepository(Entity\Project::class)
                ->find($input->getParameter("project_id"));

            if (!$project instanceof Entity\Project) {
                throw new InternalServerError("Project unavailable");
            }

            if (!$targetUser->getProjects()->contains($project)) {
                throw new AccessDeniedException("Не является участником проекта");
            }

            $targetUser->setProject($project);
        }

        if ($input->hasParameter("permissions")) {

            $targetUser->getPermissions()->forAll(function ($key, $element) {
                $this->getEntityManager()->remove($element);
                return true;
            });
            $this->getEntityManager()->flush();

            foreach ($input->getParameter("permissions") as $item) {
                $targetUser
                    ->getPermissions()
                    ->add(new Entity\UserPermission($targetUser, $item));
            }

        }

        // Группа
        if ($input->hasParameter("group_ids")) {
            $groupCollection = new ArrayCollection($this->getRepository(Entity\UserGroup::class)
                ->findBy([
                    "id" => $input->getParameter("group_ids")
                ]));

            /**
             * Удаляю связи групп пользователя не вошедшие в новую коллекцию.
             * @var \App\Entity\UserGroup $userGroup
             */
            foreach ($targetUser->getGroups() as $userGroup) {
                if (!$groupCollection->contains($userGroup)) {
                    $userGroup->getUsers()->removeElement($targetUser);
                    $targetUser->getGroups()->removeElement($userGroup);
                }
            }

            /**
             * Создаю новые связи групп с пользователем
             * @var \App\Entity\UserGroup $group
             */
            foreach ($groupCollection as $group) {
                if (!$targetUser->getGroups()->contains($group)) {
                    $group->getUsers()->add($targetUser);
                    $targetUser->getGroups()->add($group);
                }
            }
        }

        // Страна
        if ($input->hasParameter("country_id")) {
            $country = $this->getRepository(Entity\Country::class)->find($input->getParameter("country_id"));
            $targetUser->setCountry($country);
        }

        // PBX Config
        if ($input->hasParameter("pbx_configuration")) {
            $pbxConfiguration = $input->getParameter("pbx_configuration");
            $PBXConfig = $targetUser->getPbxConfig() ?? new Entity\UserPBXConfig($targetUser);

            // Credentials
            if (key_exists("credentials", $pbxConfiguration)) {
                $PBXConfig->setDisplayName($pbxConfiguration["credentials"]["display_name"]);
                $PBXConfig->setLogin($pbxConfiguration["credentials"]["login"]);
                $PBXConfig->setPassword($pbxConfiguration["credentials"]["password"]);
                $PBXConfig->setSchema($pbxConfiguration["credentials"]["schema"] ?? "wss");
                $PBXConfig->setServer($pbxConfiguration["credentials"]["server"]);
                $PBXConfig->setPort($pbxConfiguration["credentials"]["port"]);
            }

            // RTC Configuration
            if (key_exists("rtc_configuration", $pbxConfiguration)) {
                $rtcConfiguration = new stdClass();
                $rtcConfiguration->bundle_policy = $pbxConfiguration["rtc_configuration"]["bundle_policy"] ?? "balanced";
                $rtcConfiguration->ice_candidate_pool_size = $pbxConfiguration["rtc_configuration"]["ice_candidate_pool_size"] ?? 0;
                $rtcConfiguration->ice_transport_policy = $pbxConfiguration["rtc_configuration"]["ice_transport_policy"] ?? "all";
                $rtcConfiguration->rtcp_mux_policy = $pbxConfiguration["rtc_configuration"]["rtcp_mux_policy"] ?? null;
                $rtcConfiguration->certificates = [];
                $rtcConfiguration->candidate_ready_timeout = $pbxConfiguration["rtc_configuration"]["candidate_ready_timeout"] ?? 0;

                $rtcConfiguration->ice_servers = [];
                foreach ($pbxConfiguration["rtc_configuration"]["ice_servers"] ?? [] as $ice_server) {
                    $iceServer = new stdClass();

                    if (isset($ice_server["credential"]) && isset($ice_server["username"])) {
                        $iceServer->username = $ice_server["username"];
                        $iceServer->credential = $ice_server["credential"];
                        $iceServer->credential_type = $ice_server["credential_type"] ?? "password";
                    }

                    $iceServer->urls = $ice_server["urls"] ?? [];

                    $rtcConfiguration->ice_servers[] = $iceServer;
                }

                $PBXConfig->setRtcConfiguration($rtcConfiguration);
            }

            $targetUser->setPbxConfig($PBXConfig);
        }

        // PBX Config
        if ($input->hasParameter("schedule")) {
            $targetUser->setSchedule($input->getParameter("schedule"));
        }

        $this->getEntityManager()->flush();
        $this->SSEPublisher->emit("profile-changed", [], $targetUser->getId(), true);
    }
}