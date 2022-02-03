<?php

namespace App\Component\CommandBus\Command\User;

use DateTimeZone;
use App\Assert as CustomAssert;
use App\Component\CommandBus\{
    AbstractCommand,
    CommandBusHandleInterface,
    Input\InputInterface,
    Output\OutputInterface
};
use App\Entity as Entity;
use Symfony\{Component\Validator\Constraints as Assert,
    Component\Validator\ConstraintViolation,
    Component\Validator\Context\ExecutionContextInterface,
    Contracts\Translation\TranslatorInterface
};

/**$messageSuccessMap
 * Выполняет валидацию данных создания и редактирования пользователя
 */
class UserCreateValidation extends AbstractCommand implements CommandBusHandleInterface
{
    private $successfulMessagesMap = [
        "login" => "Username available"
    ];

    /**
     * @param \Symfony\Contracts\Translation\TranslatorInterface $translator
     */
    public function __construct(
        private TranslatorInterface $translator
    )
    {
    }

    /**
     * @param InputInterface                                   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @throws \Doctrine\DBAL\Exception\DriverException
     * @throws \App\Exception\Http\ConflictException
     * @throws \App\Exception\Http\InternalServerError
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "first_name" => [
                        new Assert\Optional([
                            new Assert\NotBlank(["message" => "Please enter your name"]),
                            new Assert\Length(["max" => 255])
                        ])
                    ],

                    "last_name" => [
                        new Assert\Optional([
                            new Assert\NotBlank(["message" => "Please enter your last name"]),
                            new Assert\Length(["max" => 255])
                        ])
                    ],

                    "middle_name" => [
                        new Assert\Optional([
                            new Assert\Length(["max" => 255])
                        ])
                    ],

                    "login" => [
                        new Assert\Optional([
                            new Assert\NotBlank(["message" => "Come up with a login"]),
                            new Assert\Length(["max" => 255]),
                            new Assert\Regex("/^[A-z0-9-_.@]+$/"),
                            new Assert\Callback([
                                "callback" => [$this, "uniqueLogin"]
                            ])
                        ])
                    ],

                    "password" => [
                        new Assert\Optional([
                            new Assert\NotBlank(),
                            new Assert\NotCompromisedPassword()
                        ])
                    ],

                    "project_id" => [
                        new Assert\Optional([
                            new Assert\Type("integer")
                        ])
                    ],

                    "project_ids" => [
                        new Assert\Optional([
                            new Assert\Type("array")
                        ])
                    ],

                    "group_id" => [
                        new Assert\Optional([
                            new Assert\Positive()
                        ])
                    ],

                    "country_id" => [
                        new Assert\Optional([
                            new Assert\Positive()
                        ])
                    ],

                    "phone" => [
                        new Assert\Optional([
                            new CustomAssert\PhoneNumber(),
                            new Assert\Callback([
                                "callback" => [$this, "uniquePhone"]
                            ])
                        ])
                    ],

                    "email" => [
                        new Assert\Optional([
                            new Assert\Email(),
                            new Assert\Callback([
                                "callback" => [$this, "uniqueEmail"]
                            ])
                        ])
                    ],

                    "role_id" => [
                        new Assert\Optional([
                            new Assert\NotNull(["message" => "Role required"]),
                            new Assert\Type("integer"),
                            new Assert\Callback([$this, "roleExists"])
                        ])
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
                ])
            );

        $errors = [];
        /** @var ConstraintViolation $violation */
        foreach ($violations as $violation) {
            $errors[] = [
                "property_name" => $violation->getPropertyPath(),
                "value" => $violation->getInvalidValue(),
                "message" => $this->translator->trans($violation->getMessage()),
                "status" => "failure"
            ];
        }

        $success = [];
        foreach ($input->getParameters() as $name => $value) {
            $found = false;
            foreach ($errors as $error) {
                if ($error["property_name"] == "[$name]") {
                    $found = true;
                }
            }

            if (!$found) {
                $success[] = [
                    "property_name" => "[$name]",
                    "value" => $input->getParameter($name),
                    "message" => $this->translator->trans($this->successfulMessagesMap[$name] ?? "The value is filled in correctly"),
                    "status" => "success"
                ];
            }
        }
        $output->write(array_merge($errors, array_values($success)));
    }

    /**
     * @param                                                                $value
     * @param \Symfony\Component\Validator\Context\ExecutionContextInterface $context
     */
    public function uniqueLogin($value, ExecutionContextInterface $context)
    {
        $found = $this->getEntityManager()
            ->getRepository(Entity\User::class)
            ->findOneBy([
                "login" => $value
            ]);

        if (!is_null($found)) {
            $context
                ->buildViolation("Sorry, but this login is already taken")
                ->addViolation();
        }
    }

    /**
     * @param                                                                $value
     * @param \Symfony\Component\Validator\Context\ExecutionContextInterface $context
     *
     * @return void
     */
    public function uniqueEmail($value, ExecutionContextInterface $context)
    {
        $found = $this->getEntityManager()
            ->getRepository(Entity\User::class)
            ->findOneBy([
                "email" => $value
            ]);

        if ($found) {
            $context
                ->buildViolation("Sorry, but this email is already taken")
                ->addViolation();
        }
    }

    /**
     * @param                                                                $value
     * @param \Symfony\Component\Validator\Context\ExecutionContextInterface $context
     *
     * @return void
     */
    public function uniquePhone($value, ExecutionContextInterface $context)
    {

        $found = $this->getEntityManager()
                ->getRepository(Entity\User::class)
                ->findOneBy([
                    "phone" => $value
                ]) > 0;

        if ($found) {
            $context
                ->buildViolation("Sorry, but this phone number is already taken")
                ->addViolation();
        }
    }

    /**
     * @param                                                                $value
     * @param \Symfony\Component\Validator\Context\ExecutionContextInterface $context
     *
     * @return void
     */
    public function roleExists($value, ExecutionContextInterface $context): void
    {
        $build = function () use ($context) {
            $context
                ->buildViolation("Role not exists!")
                ->addViolation();
        };

        if (gettype($value) !== "integer") {
            $build();
            return;
        }

        $found = $this->getEntityManager()
            ->getRepository(Entity\Role::class)
            ->find($value);

        if (is_null($found)) {
            $build();
        }
    }
}