<?php

namespace App\Component\CommandBus\Command\Autodialer;

use App\Component\CommandBus as CommandBus;
use App\DTO\AutodialerCallItem;
use App\Entity as Entity;
use Symfony\Component\{Validator\Constraints as Assert};

/**
 * Вызовы.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerGetCalls extends CommandBus\AbstractCommand
    implements
    CommandBus\CommandBusHandleInterface,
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
                        "only_callers" => [
                            new Assert\Optional([])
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

    /**
     * @param \App\Component\CommandBus\Input\InputInterface   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $callsRepository = $this->getEntityManager()
            ->getRepository(Entity\AutodialerCall::class);

        $paginator = $callsRepository
            ->fetch(
                autodialerId: $input->getParameter("id"),
                onlyCallers: $input->getParameter("only_callers"),
                offset: $input->getParameter("offset", 0),
                limit: $input->getParameter("count", 50)
            );

        $calls = array_map(fn($item) => $this->normalize($item), $paginator->getQuery()->getResult());

        $output->write([
            "meta" => [
                "count" => $paginator->count()
            ],
            "data" => $calls
        ]);
    }

    /**
     * @param \App\DTO\AutodialerCallItem $item
     *
     * @return array
     * @throws \Exception
     */
    private function normalize (AutodialerCallItem $item): array
    {
        $normalized = [
            "id" => $item->id,
            "is_calling" => $item->is_calling,
            "progress" => $item->progress,
            "attempts_left" => $item->attempts_left,
            "last_call_at" => $item->last_call_at,
            "next_call_at" => $item->next_call_in_at,
            "created_at" => $item->created_at,
            "external_status" => $item->external_status,
            "internal_status" => $item->internal_status,
            "you_can_call" => false,
        ];

        $normalized["last_status"] = null;
        if ($item->status_id) {
            $normalized["last_status"] = [
              "id" => $item->status_id,
              "name" => $item->status_name,
              "color" => $item->status_color,
            ];
        }

        $normalized["contact"] = null;
        if ($item->contact_id) {
            $normalized["contact"] = [
                "id" => $item->contact_id,
                "name" => $item->contact_name,
                "tz" => $item->contact_tz
            ];

            if ($item->contact_tz) {
                // Позднее время клиента!
                $eveningContactDateTime = (new \DateTime("", new \DateTimeZone($item->contact_tz)))
                    ->setTime(20, 0);
                // Раннее время клиента
                $morningContactDateTime = (new \DateTime("", new \DateTimeZone($item->contact_tz)))
                    ->setTime(8, 0);

                // Текущее время клиента!
                $contactDateTime = new \DateTime("now", new \DateTimeZone($item->contact_tz));

                if ($contactDateTime <= $eveningContactDateTime && $contactDateTime >= $morningContactDateTime) {
                    // youCanCall
                    $normalized["you_can_call"] = true;
                }
            }
        }

        return $normalized;
    }
}
