<?php

namespace App\Component\CommandBus\Command\Autodialer;

use App\Component\CommandBus as CommandBus;
use App\Entity as Entity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Журнал действий "автодозвона".
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerGetJournal extends CommandBus\AbstractCommand
    implements
    CommandBus\CommandBusHandleInterface,
    CommandBus\CommandBusBeforeHandle,
    CommandBus\CommandBusValidator
{
    /**
     * @param \App\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     * @throws \App\Exception\Http\BadRequestException
     */
    public function validate(CommandBus\Input\InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "id" => [
                            new Assert\Required(),
                            new Assert\Positive()
                        ],
                        "offset" => [
                            new Assert\Optional([
                                new Assert\PositiveOrZero()
                            ])
                        ],
                        "count" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ]
                    ]
                ])
            );


        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }

    public function beforeHandle(CommandBus\Input\InputInterface $input)
    {
        $this->input = $input;
    }

    /**
     * @param \App\Component\CommandBus\Input\InputInterface   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $journal = $this->getRepository(Entity\AutodialerJournal::class)
            ->findBy(
                [
                    "autodialer" => $input->getParameter("id")
                ],
                [
                    "id" => "desc"
                ],
                $input->getParameter("count", 50),
                $input->getParameter("offset", 0)
            );

        $normalizedJournal = [];
        foreach ($journal as $item) {
            $normalizedJournal[] = $this->normalize($item);
        }

        $output->write([
            "meta" => [
                "count" => $this->getRepository(Entity\AutodialerJournal::class)
                    ->count([
                        "autodialer" => $this->input->getParameter("id")
                    ])
            ],
            "data" => $normalizedJournal
        ]);
    }

    /**
     * @param \App\Entity\AutodialerJournal $object
     *
     * @return array
     */
    private function normalize(Entity\AutodialerJournal $object): array
    {
        return [
            "id" => $object->getId(),
            "originator" => [
                "id" => $object->getOwner()->getId(),
                "first_name" => $object->getOwner()->getFirstName(),
                "last_name" => $object->getOwner()->getLastName(),
                "middle_name" => $object->getOwner()->getMiddleName(),
                "full_name" => $object->getOwner()->getFullName(),
                "abbreviation_name" => $object->getOwner()->getAbbreviation()
            ],
            "action_text" => $object->getText(),
            "created_at" => $object->getCreatedAt(),
        ];
    }
}