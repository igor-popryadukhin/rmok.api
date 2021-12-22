<?php

namespace App\Component\CommandBus\Command\Autodialer;

use App\Component\CommandBus as CommandBus;
use App\Component\CommandBus\Input\InputInterface;
use App\Entity as Entity;
use App\Exception\Http as Http;
use App\Message as Message;
use Symfony\Component\{HttpFoundation\Request, Messenger\MessageBusInterface, Validator\Constraints as Assert};

/**
 * Добавляет контакты в автодозвон
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerAddContacts extends CommandBus\AbstractCommand
    implements
    CommandBus\CommandBusHandleInterface,
    CommandBus\CommandBusValidator
{
    public function __construct(
        private MessageBusInterface $messageBus
    )
    {
    }

    /**
     * @param \App\Component\CommandBus\Input\InputInterface $input
     *
     * @throws \App\Exception\Http\BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "autodialer_id" => [
                            new Assert\Positive()
                        ],
                        "filter_contacts" => [
                            new Assert\Collection([
                                "fields" => [
                                    "ids" => [
                                        new Assert\Optional([
                                            new Assert\Type("array")
                                        ])
                                    ],

                                    "owner_id" => [
                                        new Assert\Optional([
                                            new Assert\Positive()
                                        ])
                                    ],

                                    "project_id" => [
                                        new Assert\Optional([
                                            new Assert\Positive()
                                        ])
                                    ],
                                    "user_group_id" => [
                                        new Assert\Optional([
                                            new Assert\Positive()
                                        ])
                                    ],
                                    "q" => [
                                        new Assert\Optional([
                                            new Assert\Type(["string"])
                                        ])
                                    ],
                                    "task" => [
                                        new Assert\Optional([
                                            new Assert\Choice([
                                                "multiple" => false,
                                                "choices" => ["available", "unavailable", "overdue", "not_overdue"]
                                            ])
                                        ])
                                    ],
                                    "calling" => [
                                        new Assert\Optional([
                                            new Assert\Choice([
                                                "choices" => ["yes", "no"],
                                                "multiple" => false
                                            ])
                                        ])
                                    ],
                                    "last_call_at" => [
                                        new Assert\Optional([
                                            new Assert\Type(["string"])
                                        ])
                                    ],
                                    "contact_created_at" => [
                                        new Assert\Optional([
                                            new Assert\Type(["string"])
                                        ])
                                    ],
                                    "tag_ids" => [
                                        new Assert\Optional([
                                            new Assert\Type("array")
                                        ])
                                    ],
                                    "status_ids" => [
                                        new Assert\Optional([
                                            new Assert\Type(["array"])
                                        ])
                                    ],
                                    "utc_offset" => [
                                        new Assert\Optional([
                                            new Assert\Range([
                                                "min" => -12,
                                                "max" => 12
                                            ])
                                        ])
                                    ],
                                ]
                            ])
                        ],
                    ]
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }

    /**
     * @param \App\Component\CommandBus\Input\InputInterface   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     * @throws \App\Exception\Http\NotFoundException
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $autodialer = $this->getRepository(Entity\Autodialer::class)
            ->find($input->getParameter("autodialer_id"));

        if (!$autodialer instanceof Entity\Autodialer) {
            throw new Http\NotFoundException("Autodialer not found");
        }

        $request = Request::createFromGlobals();
        $tabID = null;

        if ($request->headers->has('tab-id')) {
            $tabID = $request->headers->get('tab-id');
        }

        $arguments = $input->getParameter("filter_contacts", []);

        if (isset($arguments["ids"]) && is_array($arguments["ids"]) && count($arguments["ids"]) > 0) {
            $arguments = [
                "ids" => $arguments["ids"]
            ];
        }

        $this->messageBus
            ->dispatch(new Message\AutodialerAddContacts(
                $arguments,
                $input->getParameter("autodialer_id"),
                $this->getUser()->getId(),
                $tabID
            ));
    }
}