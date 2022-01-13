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

        $calls = $callsRepository
            ->fetch(
                autodialerId: $input->getParameter("id"),
                offset: $input->getParameter("offset", 0),
                limit: $input->getParameter("count", 30)
            );

        $output->write([
            "meta" => [
                "count" => $calls->count()
            ],
            "data" => array_map(fn($item) => $this->normalize($item), $calls->getQuery()->getResult())
        ]);
    }

    /**
     * @param \App\DTO\AutodialerCallItem $item
     *
     * @return array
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
            ];
        }

        return $normalized;
    }
}
